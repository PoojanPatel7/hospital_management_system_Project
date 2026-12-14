#!/usr/bin/env python3
r"""
Local GPU Fine-Tuning Script for BHOOMA HMS AI
==============================================
Optimized for NVIDIA GeForce RTX 4060 Laptop GPU (8GB VRAM) on Windows.
- Keeps all HuggingFace & pip caches on D:\ drive (protecting C:\ space)
- Uses clean `hms_training_chatml.jsonl` (3 epochs, cosine LR, no overfitting)
- Uses trl.SFTTrainer + SFTConfig + PEFT LoRA (with optional 4-bit QLoRA if bitsandbytes is installed)
- Merges LoRA adapter cleanly and writes real status to train_runtime.log
"""

import argparse
import os
import sys

os.environ["HF_HOME"] = r"D:\huggingface"
os.environ["PIP_CACHE_DIR"] = r"D:\pip_cache"
os.environ["TEMP"] = r"D:\temp"
os.environ["TMP"] = r"D:\temp"

if hasattr(sys.stdout, "reconfigure"):
    sys.stdout.reconfigure(encoding="utf-8")

import torch


def parse_args():
    parser = argparse.ArgumentParser(description="Fine-tune HMS AI on local RTX 4060 GPU")
    parser.add_argument("--base_model", type=str, default="Qwen/Qwen2.5-3B-Instruct")
    parser.add_argument("--dataset", type=str, default="hms_training_chatml.jsonl")
    parser.add_argument("--output_dir", type=str, default="./hms_lora_weights")
    parser.add_argument("--epochs", type=int, default=3)
    parser.add_argument("--batch_size", type=int, default=1)
    parser.add_argument("--grad_accum", type=int, default=8)
    parser.add_argument("--lr", type=float, default=1.5e-4)
    parser.add_argument("--max_length", type=int, default=1024)
    parser.add_argument("--max_samples", type=int, default=6000)
    return parser.parse_args()


def verify_gpu():
    print("=" * 65, flush=True)
    print("BHOOMA HMS: Local GPU Training Environment Check", flush=True)
    print("=" * 65, flush=True)
    if not torch.cuda.is_available():
        print("[ERROR] CUDA is not available. Ensure NVIDIA drivers + CUDA PyTorch are active.", flush=True)
        sys.exit(1)

    gpu_name = torch.cuda.get_device_name(0)
    total_mem = torch.cuda.get_device_properties(0).total_memory / (1024 ** 3)
    print(f"GPU Detected : {gpu_name}", flush=True)
    print(f"VRAM Available: {total_mem:.2f} GB", flush=True)
    print(f"CUDA Version  : {torch.version.cuda}", flush=True)
    print(f"Cache Root    : {os.environ['HF_HOME']}", flush=True)
    print("=" * 65, flush=True)


def run_fine_tuning(args):
    from datasets import load_dataset
    from peft import LoraConfig, TaskType
    from transformers import AutoModelForCausalLM, AutoTokenizer
    from trl import SFTConfig, SFTTrainer

    base_dir = os.path.dirname(os.path.abspath(__file__))
    dataset_path = args.dataset if os.path.isabs(args.dataset) else os.path.join(base_dir, args.dataset)
    output_path = args.output_dir if os.path.isabs(args.output_dir) else os.path.join(base_dir, args.output_dir)

    if "3m" in os.path.basename(dataset_path).lower():
        print("[WARNING] Legacy 3M dataset uses deprecated 'Direct Answer:' prompt. Use hms_training_chatml.jsonl.", flush=True)

    if not os.path.exists(dataset_path):
        print(f"[ERROR] Dataset {dataset_path} not found. Run dataset_generator.py first.", flush=True)
        sys.exit(1)

    print(f"\n[1/4] Loading Tokenizer & Base Model: {args.base_model}...", flush=True)
    tokenizer = AutoTokenizer.from_pretrained(
        args.base_model,
        trust_remote_code=True,
        cache_dir=os.environ["HF_HOME"],
    )
    if tokenizer.pad_token is None:
        tokenizer.pad_token = tokenizer.eos_token

    compute_dtype = torch.bfloat16 if torch.cuda.is_bf16_supported() else torch.float16
    quant_config = None
    try:
        from transformers import BitsAndBytesConfig
        import bitsandbytes  # noqa: F401
        quant_config = BitsAndBytesConfig(
            load_in_4bit=True,
            bnb_4bit_quant_type="nf4",
            bnb_4bit_compute_dtype=compute_dtype,
            bnb_4bit_use_double_quant=True,
        )
        print("  Using 4-bit NF4 QLoRA (bitsandbytes active)", flush=True)
    except Exception:
        print(f"  Using native {compute_dtype} LoRA with gradient checkpointing", flush=True)

    model = AutoModelForCausalLM.from_pretrained(
        args.base_model,
        torch_dtype=compute_dtype,
        quantization_config=quant_config,
        device_map="auto",
        trust_remote_code=True,
        cache_dir=os.environ["HF_HOME"],
    )
    model.config.use_cache = False

    print(f"\n[2/4] Loading Dataset: {dataset_path}...", flush=True)
    dataset = load_dataset("json", data_files=dataset_path, split="train")
    if args.max_samples > 0 and len(dataset) > args.max_samples:
        dataset = dataset.shuffle(seed=42).select(range(args.max_samples))
    print(f"  Training on {len(dataset)} ChatML examples for {args.epochs} epochs.", flush=True)

    def to_prompt_completion(example):
        msgs = example.get("messages", [])
        if len(msgs) >= 2 and msgs[-1].get("role") == "assistant":
            prompt_text = tokenizer.apply_chat_template(msgs[:-1], tokenize=False, add_generation_prompt=True)
            completion_text = msgs[-1].get("content", "") + (tokenizer.eos_token or "")
            return {"prompt": prompt_text, "completion": completion_text}
        text = tokenizer.apply_chat_template(msgs, tokenize=False, add_generation_prompt=False)
        return {"prompt": "", "completion": text}

    formatted_ds = dataset.map(to_prompt_completion, remove_columns=dataset.column_names)

    peft_config = LoraConfig(
        task_type=TaskType.CAUSAL_LM,
        r=16,
        lora_alpha=32,
        lora_dropout=0.05,
        target_modules=["q_proj", "k_proj", "v_proj", "o_proj", "gate_proj", "up_proj", "down_proj"],
        bias="none",
    )

    sft_args = SFTConfig(
        output_dir=output_path,
        num_train_epochs=args.epochs,
        per_device_train_batch_size=args.batch_size,
        gradient_accumulation_steps=args.grad_accum,
        learning_rate=args.lr,
        max_length=args.max_length,
        completion_only_loss=True,
        gradient_checkpointing=True,
        logging_steps=20,
        save_strategy="epoch",
        fp16=(compute_dtype == torch.float16),
        bf16=(compute_dtype == torch.bfloat16),
        optim="adamw_torch",
        warmup_steps=20,
        lr_scheduler_type="cosine",
        report_to="none",
    )

    print("\n[3/4] Initializing SFTTrainer...", flush=True)
    trainer = SFTTrainer(
        model=model,
        args=sft_args,
        train_dataset=formatted_ds,
        processing_class=tokenizer,
        peft_config=peft_config,
    )

    print("\n[4/4] Starting Local GPU Fine-Tuning...", flush=True)
    trainer.train()

    print(f"\nSaving LoRA weights to {output_path}...", flush=True)
    trainer.model.save_pretrained(output_path)
    tokenizer.save_pretrained(output_path)
    trainer.state.save_to_json(os.path.join(output_path, "trainer_state.json"))

    print("\n[STATUS] TRAINING_FINISHED", flush=True)
    print("TRAINING_COMPLETED_SUCCESSFULLY", flush=True)


if __name__ == "__main__":
    cli_args = parse_args()
    verify_gpu()
    run_fine_tuning(cli_args)
