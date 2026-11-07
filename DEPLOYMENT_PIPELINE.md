# 🌐 Hospital Management System — Deployment & Tunneling Pipelines

This document outlines the **two official networking pipelines** for running the Hospital Management System on an on-premises local machine while making it securely accessible from anywhere in the world 24/7.

---

## 📑 Table of Contents
1. [Architecture Overview](#1-architecture-overview)
2. [Pipeline A: Current Live Pipeline (Ngrok + Master Control Panel)](#2-pipeline-a-current-live-pipeline-ngrok--master-control-panel)
   - [USB Pen Drive 1-Click Deployment](#usb-pen-drive-1-click-deployment)
   - [Master Control Panel Dashboard](#master-control-panel-dashboard)
   - [Windows Background Service Setup](#windows-background-service-setup)
3. [Pipeline B: Future Enterprise Pipeline (Cloudflare Tunnel + Custom Domain)](#3-pipeline-b-future-enterprise-pipeline-cloudflare-tunnel--custom-domain)
   - [Subdomain Isolation Architecture](#subdomain-isolation-architecture)
   - [Zero-Downtime GoDaddy DNS Migration Plan](#zero-downtime-godaddy-dns-migration-plan)
   - [Step-by-Step Setup Guide](#step-by-step-setup-guide)
   - [High-Volume Optimization (12 Users & 1,200 Images/Day)](#high-volume-optimization-12-users--1200-imagesday)
4. [Pipeline Comparison Matrix](#4-pipeline-comparison-matrix)
5. [Maintenance, Health Checks & Troubleshooting](#5-maintenance-health-checks--troubleshooting)

---

## 1. Architecture Overview

```mermaid
flowchart TD
    subgraph RemoteUsers["Worldwide Remote Users (Doctors / Staff)"]
        Mobile["📱 Mobile Phones (4G/5G)"]
        Laptop["💻 Remote Laptops / Tablets"]
    end

    subgraph EdgeGateways["Edge Gateway Pipelines"]
        direction TB
        subgraph PipelineA["Pipeline A: Current (Dev / Demo)"]
            NgrokEdge["Ngrok Edge Gateway<br/><code>*.ngrok-free.dev</code>"]
        end
        subgraph PipelineB["Pipeline B: Future (Enterprise Production)"]
            CFEdge["Cloudflare Global Edge Network<br/><code>portal.bhoomaahospital.com</code>"]
        end
    end

    subgraph ClientPremises["Hospital On-Premises Client PC (Wi-Fi / LAN)"]
        TunnelClient["cloudflared / ngrok Windows Service"]
        ControlPanel["Master Control Panel<br/><code>http://localhost:8585/</code>"]
        Apache["Apache Web Server (Port 80)"]
        MySQL["MariaDB / MySQL (Port 3306)"]
        Storage["Local SSD Storage (Encrypted Patient Records & Photos)"]
    end

    RemoteUsers -->|HTTPS| PipelineA
    RemoteUsers -->|HTTPS| PipelineB

    NgrokEdge -->|Encrypted Outbound Tunnel| TunnelClient
    CFEdge -->|Encrypted Outbound Tunnel| TunnelClient

    TunnelClient --> Apache
    Apache --> Storage
    Apache --> MySQL
    ControlPanel -.->|Supervises & Manages| Apache
    ControlPanel -.->|Supervises & Manages| MySQL
    ControlPanel -.->|Supervises & Manages| TunnelClient
```

---

## 2. Pipeline A: Current Live Pipeline (Ngrok + Master Control Panel)

Pipeline A is active out of the box and provides a zero-configuration permanent tunnel without needing a custom domain name.

* **Permanent Endpoint:** `https://underling-refurnish-clothing.ngrok-free.dev/Hospital%20Management%20System/dashboard.php`
* **Protocol:** Encrypted HTTPS over Outbound TCP/TLS.
* **Firewall Requirement:** Zero open inbound ports required on the local router.

### USB Pen Drive 1-Click Deployment
To deploy this system to any client PC using a USB drive:
1. Copy the entire `xampp` directory to the root of a USB flash drive.
2. Plug the USB into the client's PC and copy `xampp` to `C:\` or `D:\`.
3. Open the folder and double-click:
   ```cmd
   START_CONTROL_PANEL.bat
   ```
4. A local web engine initializes on `http://localhost:8585/` and automatically pops open the default web browser.

### Master Control Panel Dashboard
The Control Panel (`ControlPanel/index.html`) is an on-premises management dashboard featuring:
* **Master Power Switch:** "START ALL ENGINES" brings up MySQL, Apache, and Ngrok in sequence.
* **Independent Service Toggles:** Turn Apache, MariaDB, or Ngrok ON/OFF with live PID detection.
* **1-Click Database Import:** Automatically initializes and restores `hospital_db` from `Database/hospital_db (1).sql`.
* **Embedded CMD/PowerShell Terminal:** Live execution log output with status colors, command history, and a custom command input bar (`cmd>`).
* **24/7 Automation Helpers:** Disables Windows sleep and configures background auto-start.

### Windows Background Service Setup
To keep the tunnel running 24/7 through reboots and Wi-Fi disconnects:
```cmd
:: Run as Administrator
install_hospital_tunnel_service.bat
```
This registers `ngrok` as a native Windows Service pointing to `ControlPanel/ngrok.yml`.

---

## 3. Pipeline B: Future Enterprise Pipeline (Cloudflare Tunnel + Custom Domain)

Pipeline B is the recommended production standard for **Bhoomaa Hospital** (`bhoomaahospital.com`). It delivers **unlimited free bandwidth**, enterprise-grade DDoS mitigation, zero warning banners, and sub-second global latency.

### Subdomain Isolation Architecture
The client's main public marketing website is hosted on DigitalOcean (`167.71.236.138`) via GoDaddy DNS. 

**Critical Guarantee:** The main public website will **never** be touched or taken down. We isolate the management system using a dedicated subdomain:

```mermaid
graph LR
    User["Visitor / Patient"] -->|Visits| Root["https://bhoomaahospital.com"]
    Root -->|Points to DigitalOcean IP 167.71.236.138| StaticSite["Existing Hospital Public Website (Untouched)"]

    Staff["Doctor / Hospital Staff"] -->|Visits| Sub["https://portal.bhoomaahospital.com"]
    Sub -->|Cloudflare Tunnel| LocalPC["On-Premises Client PC (XAMPP / MariaDB)"]
```

### Zero-Downtime GoDaddy DNS Migration Plan
When moving DNS management to Cloudflare:
1. Create a free account at [cloudflare.com](https://dash.cloudflare.com/).
2. Add `bhoomaahospital.com` $\rightarrow$ select the **Free Plan ($0)**.
3. Cloudflare automatically queries and imports all existing DNS records:
   * `A bhoomaahospital.com` $\rightarrow$ `167.71.236.138` (Preserved)
   * `CNAME www` $\rightarrow$ `bhoomaahospital.com` (Preserved)
   * All existing MX / email / verification records (Preserved).
4. In GoDaddy DNS settings, replace the existing nameservers (`domaincontrol.com`) with Cloudflare's assigned nameservers (e.g., `lex.ns.cloudflare.com` & `nina.ns.cloudflare.com`).
5. Propagation completes with **zero downtime** for the public website.

### Step-by-Step Setup Guide

#### Step 1: Create the Cloudflare Tunnel
1. Open **Cloudflare Zero Trust** $\rightarrow$ **Networks** $\rightarrow$ **Tunnels**.
2. Click **Add a Tunnel** $\rightarrow$ select **Cloudflared**.
3. Name the tunnel: `bhoomaa-hospital-server`.
4. Select **Windows 64-bit** and copy the generated PowerShell command:
   ```powershell
   cloudflared.exe service install <TUNNEL_TOKEN>
   ```
5. Open PowerShell as Administrator on the hospital PC and run the command.

#### Step 2: Route the Subdomain
1. In the Tunnel's **Public Hostname** tab, configure:
   * **Subdomain:** `portal` (or `app`)
   * **Domain:** `bhoomaahospital.com`
   * **Service Type:** `HTTP`
   * **URL:** `localhost:80`
   * **HTTP Host Header:** `localhost`
2. Save Hostname. The system is immediately live at:
   `https://portal.bhoomaahospital.com`

---

### High-Volume Optimization (12 Users & 1,200 Images/Day)

For an active hospital environment with 12 concurrent staff members uploading patient photos, lab scans, and medical reports 24/7:

#### 1. PHP Runtime Tuning (`php.ini`)
Update `xampp/php/php.ini` to support high-resolution camera uploads without truncation:
```ini
upload_max_filesize = 32M
post_max_size = 48M
memory_limit = 256M
max_execution_time = 300
max_input_time = 300
max_file_uploads = 50
```

#### 2. Apache VirtualHost Root Mapping
To make `https://portal.bhoomaahospital.com` open the hospital app directly without requiring `/Hospital%20Management%20System/` in the URL:
Add to `xampp/apache/conf/extra/httpd-vhosts.conf`:
```apache
<VirtualHost *:80>
    ServerName portal.bhoomaahospital.com
    ServerAlias localhost
    DocumentRoot "D:/xampp/htdocs/Hospital Management System"
    <Directory "D:/xampp/htdocs/Hospital Management System">
        Options Indexes FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

#### 3. Client PC Power & Wi-Fi Hardening
To prevent the on-premises server PC from dropping connection during Wi-Fi power-save or standby:
```cmd
:: Disable Standby and Sleep when plugged in
powercfg -change -standby-timeout-ac 0
powercfg -change -hibernate-timeout-ac 0

:: Set Wi-Fi Adapter to Maximum Performance in Power Options
powercfg -setacvalueindex SCHEME_CURRENT 19cbb8fa-5279-450e-9fac-8a3d5fedd0c1 12bbebe6-58d6-4636-95bb-3217ef867c1a 0
powercfg -setactive SCHEME_CURRENT
```

---

## 4. Pipeline Comparison Matrix

| Feature | Pipeline A (Ngrok Free) | Pipeline B (Cloudflare Enterprise Tunnel) |
| :--- | :--- | :--- |
| **Status** | 🟢 **Active Now** | 🚀 **Ready for Hospital Go-Live** |
| **Domain** | `*.ngrok-free.dev` | `portal.bhoomaahospital.com` |
| **Cost** | $0 / month | $0 / month (uses existing domain) |
| **Bandwidth Limit** | 1 GB / month cap (Fails under heavy uploads) | **Unlimited (0 GB cap, 100% free forever)** |
| **Daily Upload Capacity** | ~20–50 light images | **1,200+ high-res images daily (24/7)** |
| **First-Visit Screen** | Warning interstitial ("Visit Site" button) | **Clean (Opens directly, zero warnings)** |
| **Public Site Impact** | None | **Zero (Existing website remains untouched)** |
| **SSL/TLS Security** | Automated HTTPS | Automated Enterprise Cloudflare SSL |
| **Windows Service** | Built-in | Native `cloudflared` Service |

---

## 5. Maintenance, Health Checks & Troubleshooting

### Diagnostic Endpoints
* **Local Control Hub:** `http://localhost:8585/`
* **Local App:** `http://localhost/Hospital%20Management%20System/dashboard.php`
* **Local Database (phpMyAdmin):** `http://localhost/phpmyadmin`
* **Ngrok Local Diagnostics:** `http://127.0.0.1:4040/status`

### Service Management Commands
```cmd
:: Check running services
tasklist | findstr /i "httpd mysqld ngrok cloudflared"

:: Restart Apache & MySQL via XAMPP batch
D:\xampp\apache_stop.bat && D:\xampp\apache_start.bat
D:\xampp\mysql_stop.bat && D:\xampp\mysql_start.bat

:: Test Database Connectivity
D:\xampp\mysql\bin\mysql.exe -u root -e "SELECT COUNT(*) FROM hospital_db.patients;"
```

---
*Authored for the Hospital Management System Enterprise Deployment Architecture.*
