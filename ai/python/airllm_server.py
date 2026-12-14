#!/usr/bin/env python3
"""
AirLLM Local 70B HTTP Bridge for BHOOMA HMS
==========================================
Runs a persistent local HTTP server on 127.0.0.1:11435 so PHP does not reload
the model on every request. Forces all caches to D:\\ drive to protect C:\\.

Install prerequisites (only if running local AirLLM 70B):
  D:\\ai_env\\Scripts\\python.exe -m pip install airllm bitsandbytes

Usage:
  D:\\ai_env\\Scripts\\python.exe ai/python/airllm_server.py --port 11435
"""

import argparse
import importlib.util
import json
import os
import shutil
import sys
import threading
from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer

# Force caches and temp storage onto D:\ drive (C:\ only has ~12GB free)
os.environ["HF_HOME"] = r"D:\huggingface"
os.environ["PIP_CACHE_DIR"] = r"D:\pip_cache"
os.environ["TEMP"] = r"D:\temp"
os.environ["TMP"] = r"D:\temp"

if hasattr(sys.stdout, "reconfigure"):
    sys.stdout.reconfigure(encoding="utf-8")

os.makedirs(r"D:\huggingface", exist_ok=True)
os.makedirs(r"D:\temp", exist_ok=True)

_MODEL_LOCK = threading.Lock()
_LOADED_MODEL = None
_LOADED_MODEL_ID = None


def check_runtime_status():
    airllm_ok = importlib.util.find_spec("airllm") is not None
    bnb_ok = importlib.util.find_spec("bitsandbytes") is not None
    torch_ok = importlib.util.find_spec("torch") is not None
    cuda_ok = False
    vram_gb = 0.0
    if torch_ok:
        try:
            import torch
            cuda_ok = torch.cuda.is_available()
            if cuda_ok:
                vram_gb = round(torch.cuda.get_device_properties(0).total_memory / (1024 ** 3), 2)
        except Exception:
            pass

    d_free_gb = round(shutil.disk_usage("D:\\").free / (1024 ** 3), 2) if os.path.exists("D:\\") else 0.0
    return {
        "status": "ok",
        "airllm_installed": airllm_ok,
        "bitsandbytes_installed": bnb_ok,
        "torch_installed": torch_ok,
        "cuda_available": cuda_ok,
        "vram_gb": vram_gb,
        "d_drive_free_gb": d_free_gb,
        "hf_home": os.environ.get("HF_HOME"),
        "loaded_model": _LOADED_MODEL_ID,
    }


def format_chat_prompt(tokenizer, messages):
    if hasattr(tokenizer, "apply_chat_template"):
        try:
            return tokenizer.apply_chat_template(messages, tokenize=False, add_generation_prompt=True)
        except Exception:
            pass
    parts = []
    for m in messages:
        role = m.get("role", "user").upper()
        content = m.get("content", "")
        parts.append(f"### {role}:\n{content}\n")
    parts.append("### ASSISTANT:\n")
    return "\n".join(parts)


def get_or_load_model(model_id):
    global _LOADED_MODEL, _LOADED_MODEL_ID
    if _LOADED_MODEL is not None and _LOADED_MODEL_ID == model_id:
        return _LOADED_MODEL

    if importlib.util.find_spec("airllm") is None:
        raise RuntimeError(
            "Python package 'airllm' is not installed in D:\\ai_env. "
            "Run: D:\\ai_env\\Scripts\\python.exe -m pip install airllm bitsandbytes"
        )

    # Guard disk space for uncached 70B+ checkpoints
    is_huge = any(tag in model_id.lower() for tag in ("70b", "72b", "65b", "120b"))
    cache_dir_name = "models--" + model_id.replace("/", "--")
    already_cached = os.path.exists(os.path.join(r"D:\huggingface\hub", cache_dir_name))
    d_free_gb = shutil.disk_usage("D:\\").free / (1024 ** 3)
    if is_huge and not already_cached and d_free_gb < 150:
        raise RuntimeError(
            f"Insufficient free space on D:\\ ({d_free_gb:.1f} GB free) to download & shard uncached 70B model '{model_id}'. "
            "Free at least 160-200 GB on D:\\ or use OpenAI-compatible 70B API / local Ollama 7B-8B."
        )

    from airllm import AutoModel

    use_4bit = importlib.util.find_spec("bitsandbytes") is not None
    kwargs = {"compression": "4bit"} if use_4bit else {}
    print(f"[AirLLM] Loading '{model_id}' (kwargs={kwargs}, HF_HOME={os.environ['HF_HOME']})...", flush=True)
    model = AutoModel.from_pretrained(model_id, **kwargs)
    _LOADED_MODEL = model
    _LOADED_MODEL_ID = model_id
    return _LOADED_MODEL


def run_generation(model_id, messages, max_new_tokens=512, max_length=2048):
    with _MODEL_LOCK:
        model = get_or_load_model(model_id)
        prompt_text = format_chat_prompt(model.tokenizer, messages)
        tokens = model.tokenizer(
            [prompt_text],
            return_tensors="pt",
            return_attention_mask=False,
            truncation=True,
            max_length=min(int(max_length), 4096),
            padding=False,
        )
        input_ids = tokens["input_ids"]
        try:
            import torch
            if torch.cuda.is_available():
                input_ids = input_ids.cuda()
        except Exception:
            pass

        output = model.generate(
            input_ids,
            max_new_tokens=min(int(max_new_tokens), 1024),
            use_cache=True,
            return_dict_in_generate=True,
        )
        seq = output.sequences[0]
        prompt_len = input_ids.shape[1]
        generated_ids = seq[prompt_len:] if len(seq) > prompt_len else seq
        return model.tokenizer.decode(generated_ids, skip_special_tokens=True).strip()


class AirLlmHandler(BaseHTTPRequestHandler):
    def log_message(self, format, *args):
        return

    def _send_json(self, code, payload):
        body = json.dumps(payload, ensure_ascii=False).encode("utf-8")
        self.send_response(code)
        self.send_header("Content-Type", "application/json; charset=utf-8")
        self.send_header("Content-Length", str(len(body)))
        self.end_headers()
        self.wfile.write(body)

    def do_GET(self):
        if self.path.rstrip("/") == "/health":
            self._send_json(200, check_runtime_status())
            return
        self._send_json(404, {"error": "Not found"})

    def do_POST(self):
        path = self.path.rstrip("/")
        if path not in ("/v1/chat", "/v1/chat/stream"):
            self._send_json(404, {"error": "Not found"})
            return

        length = int(self.headers.get("Content-Length", 0) or 0)
        raw = self.rfile.read(length) if length > 0 else b"{}"
        try:
            req = json.loads(raw.decode("utf-8"))
        except Exception as e:
            self._send_json(400, {"error": f"Invalid JSON: {e}"})
            return

        model_id = req.get("model") or "meta-llama/Llama-3.3-70B-Instruct"
        messages = req.get("messages") or []
        max_new_tokens = req.get("max_new_tokens", 512)
        max_length = req.get("max_length", 2048)

        try:
            text = run_generation(model_id, messages, max_new_tokens=max_new_tokens, max_length=max_length)
            if path == "/v1/chat/stream":
                self.send_response(200)
                self.send_header("Content-Type", "application/x-ndjson; charset=utf-8")
                self.end_headers()
                # Emit in clean word chunks so PHP SSE relays smoothly
                words = text.split(" ")
                for idx in range(0, len(words), 6):
                    part = " ".join(words[idx : idx + 6]) + (" " if idx + 6 < len(words) else "")
                    line = json.dumps({"content": part}, ensure_ascii=False) + "\n"
                    self.wfile.write(line.encode("utf-8"))
                    self.wfile.flush()
                return
            self._send_json(200, {"message": {"role": "assistant", "content": text}, "model": model_id})
        except Exception as e:
            self._send_json(500, {"error": str(e)})


def main():
    parser = argparse.ArgumentParser(description="AirLLM HTTP Bridge Server")
    parser.add_argument("--host", default="127.0.0.1")
    parser.add_argument("--port", type=int, default=11435)
    args = parser.parse_args()

    server = ThreadingHTTPServer((args.host, args.port), AirLlmHandler)
    print(f"[AirLLM] Listening on http://{args.host}:{args.port} (HF_HOME={os.environ['HF_HOME']})", flush=True)
    server.serve_forever()


if __name__ == "__main__":
    main()
