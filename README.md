# PrintSecure (Printorox)

> A modern, secure cloud-to-counter print job management and automation platform. Built with Laravel 12, Svelte 5, Inertia.js v2, Tailwind CSS v4, and DaisyUI.

PrintSecure connects customer smartphones directly to print shop counters. Customers scan a shop's QR code, upload documents, configure individual print settings per file (copies, color mode, page ranges), and pay. At the shop, counter staff or the companion **PrintSecure Desk** desktop application verifies a secure 4-digit collection code (OTP) and automatically spools the files to local Xerox and office printers.

- **Live Web Application:** [https://printsecure.shop](https://printsecure.shop)
- **Backend Repository:** [https://github.com/gnanasekaran08/printsecure](https://github.com/gnanasekaran08/printsecure)
- **Desktop Counter App (Electron):** [https://github.com/gnanasekaran08/printsecure_desk](https://github.com/gnanasekaran08/printsecure_desk)

---

## Table of Contents

- [Features Overview](#features-overview)
- [Default Admin & Demo Credentials](#default-admin--demo-credentials)
- [System Architecture & Workflow](#system-architecture--workflow)
- [Multi-File Upload & Per-Document Settings](#multi-file-upload--per-document-settings)
- [Desktop App (PrintSecure Desk) Integration](#desktop-app-printsecure-desk-integration)
  - [Desktop Integration Workflow](#desktop-integration-workflow)
  - [Code Example (Node.js / Electron)](#code-example-nodejs--electron)
  - [Code Example (Python Print Agent)](#code-example-python-print-agent)
- [REST API Reference (v1)](#rest-api-reference-v1)
  - [1. Upload Documents & Settings](#1-upload-documents--settings)
  - [2. Confirm Payment](#2-confirm-payment)
  - [3. Verify OTP & Retrieve Print Files](#3-verify-otp--retrieve-print-files)
  - [4. Lookup Print Job Status](#4-lookup-print-job-status)
  - [5. Mark Job as Completed](#5-mark-job-as-completed)
  - [6. Delete Print Job & Clean Storage](#6-delete-print-job--clean-storage)
  - [7. Configure Printout Cost Rates](#7-configure-printout-cost-rates)
- [Database Schema Updates](#database-schema-updates)
- [Tech Stack](#tech-stack)
- [Installation & Setup](#installation--setup)
- [Testing](#testing)
- [Code Quality](#code-quality)
- [License](#license)

---

## Features Overview

### 1. QR Code Customer Entry (`/scan` & `/print/{shop_uuid?}`)
- **Built-in Camera Scanner:** Customers scan shop counter QR stands directly from mobile browsers with zero app installation.
- **Shop-Specific Routing:** Dynamic route `/print/{shop_uuid}` loads the selected shop's profile, active operational status, and custom per-page pricing.

### 2. Multi-File Upload with Individual Print Settings (`/print`)
- **Supported File Types:** PDF, Word (`.doc`, `.docx`), and images (`.jpg`, `.jpeg`, `.png`). Max 10MB per file.
- **Granular Per-Document Settings:**
  - `no_of_copies`: Individual copies multiplier (1 to 100).
  - `is_color_print`: Independent Black & White vs Full Color toggle per file.
  - `printed_pages`: Custom page extraction rules:
    - `all`: Prints all pages in the file.
    - `odd`: Prints odd-numbered pages only (1, 3, 5...).
    - `even`: Prints even-numbered pages only (2, 4, 6...).
    - `specific`: Specific page range/list (e.g., `1-3, 5, 8-10`).
- **Live Automatic Cost Estimation:** Real-time calculation using estimated page counts, custom page ranges, copies multiplier, and the target shop's configured B&W/color rates.
- **Offline / LocalStorage Session Caching:** Active print jobs and collection codes persist in browser `localStorage`, ensuring customers retain receipt tracking across page reloads.

### 3. Collection Security & 4-Digit OTP Verification
- **6-Digit Document Number (`doc_no`):** Public receipt number for customer tracking and physical counter lookup.
- **4-Digit Collection Code (`otp`):** Secure collection pin generated only upon verified payment.
- **Isolated File Storage:** Files remain locked in `storage/app/public/print-jobs/{uuid}/` and cannot be downloaded or spooled until the 4-digit code is verified.
- **Auto-Expiration:** Secure 24-hour collection expiration window.

### 4. Admin & Shop Counter Dashboard (`/dashboard`)
- **Real-Time KPI Insights:**
  - **Total Jobs:** All recorded active print jobs across the shop.
  - **Today's Jobs:** Total print requests submitted today with badge indicator.
  - **Ready to Print:** Paid jobs awaiting customer 4-digit OTP verification.
  - **Verified:** Jobs where counter staff verified the collection code.
  - **Completed:** Physical print jobs fulfilled.
  - **Total Collection:** Gross revenue formatted in Indian Rupees (`₹`).
  - **Network Shops:** Total registered Xerox counters.
- **Recent Print Jobs Stream:** Quick table displaying the latest incoming print jobs, dynamic status badges, customer doc numbers, and inspection shortcuts.

### 5. Print Jobs Management (`/print-jobs`)
- **Dynamic Status Tabs:** Instant filtering across `All Jobs`, `Ready to Print`, `Verified`, `Completed`, and `Pending` with real-time record counts.
- **Multi-Field Live Search:** Instant search by 6-digit Document Number, Xerox Shop Name, or uploaded document filenames.
- **Itemized Attachment Badges:** Displays file chips with copy multipliers (`2x`), color mode (`Color` / `B&W`), and page rules (`Odd`, `Even`, `All`, `p. 1-3`).
- **Job Details Slide-Over Drawer:** Full inspection view showing customer OTP, expiration countdown, per-file pricing breakdown, and action triggers.
- **OTP Verification Modal (`ShowPrintOTPModal.svelte`):** 4-digit OTP input with auto-advance, paste support, and browser iframe printing.
- **Storage Cleanup:** One-click disk purge to permanently delete uploaded files and mark `removed_at = now()`.

### 6. Shop Network Management (`/shops`)
- Multi-shop counter configuration with customizable pricing:
  - `normal_print_price`: Default Black & White rate per page.
  - `color_print_price`: Full Color rate per page.
  - `double_sided_print_price`: Duplex print rate per page.
- Built-in counter QR code generator with printable downloads for physical shop display.

---

## Default Admin & Demo Credentials

### Local Development
| Field | Value |
|---|---|
| **Email** | `admin@printorox.com` |
| **Password** | `password` |
| **Role** | `admin` |
| **Dashboard URL** | `http://printorox.test/dashboard` (or `http://localhost:8000/dashboard`) |
| **Print Jobs URL** | `http://printorox.test/print-jobs` |

### Production / Demo Cloud
| Field | Value |
|---|---|
| **Login URL** | [https://printsecure.shop/login](https://printsecure.shop/login) |
| **Email** | `code@dev.io` |
| **Password** | `password` |

---

## System Architecture & Workflow

```
Customer Smartphone              Cloud / Backend (Laravel 12)            Desktop Counter App (Electron)
───────────────────              ────────────────────────────            ──────────────────────────────
        │                                     │                                        │
 1. Scans Counter QR                          │                                        │
    Uploads files with                        │                                        │
    per-document settings ──────────────────> │                                        │
        │                                     │                                        │
 2. Completes payment                         │                                        │
    Receives 6-digit Doc No                   │                                        │
    & 4-digit Collection OTP <─────────────── │                                        │
        │                                     │                                        │
 3. Shows 4-digit code at Xerox counter       │                                        │
    ─────────────────────────────────────────────────────────────────────────────────> │
                                              │                                        │
                                              │ <── 4. Validates 4-digit OTP ───────── │
                                              │        (POST /api/v1/print/verify-otp) │
                                              │                                        │
                                              │ ─── Returns verified file URLs ──────> │
                                              │     & exact print specifications       │
                                              │                                        │
                                              │                                 5. Automatically spools
                                              │                                    to local USB/network
                                              │                                    Xerox printer
                                              │                                        │
                                              │ <── 6. Marks completed ─────────────── │
                                              │        (POST /api/v1/print/complete)   │
                                              │                                        │
```

---

## Multi-File Upload & Per-Document Settings

Each uploaded document supports dedicated print parameters rather than forcing global job-wide settings:

```json
[
  {
    "no_of_copies": 2,
    "is_color_print": false,
    "printed_pages": "all",
    "specific_pages": null
  },
  {
    "no_of_copies": 1,
    "is_color_print": true,
    "printed_pages": "specific",
    "specific_pages": "1-3, 5"
  }
]
```

- When `printed_pages` is `odd` or `even`, page count is automatically halved.
- When `printed_pages` is `specific`, parsed page spans (e.g., `1-3, 5` = 4 pages) are computed dynamically.
- Costs for each file are computed independently based on copies, pages, and shop rates, then aggregated into `total_cost`.

---

## Desktop App (PrintSecure Desk) Integration

The companion desktop application repository is located at:
**[https://github.com/gnanasekaran08/printsecure_desk](https://github.com/gnanasekaran08/printsecure_desk)**

Built with **Electron**, **React**, and **Tailwind CSS**, it runs directly on the shop counter PC and provides:
1. **Local Printer Discovery:** Automatically enumerates connected USB and network printers using `webContents.getPrintersAsync()`.
2. **4-Digit Code Verification Modal:** Native recreation of the counter verification screen with auto-advancing digit inputs.
3. **Silent Auto-Printing:** Automatically downloads verified documents and sends silent print jobs to the selected printer using individual file specifications.
4. **Shop Management:** Add new Xerox shop branches directly from the counter tool.
5. **Today's Summary & Overall Stats:** Live operational analytics, page volume, and earnings.

### Desktop Integration Workflow

```
1. Customer presents 6-digit Doc No (e.g. 912938) & 4-digit OTP (e.g. 5594).
                              │
2. Desktop App: POST /api/v1/print/verify-otp { doc_no: 912938, otp: "5594" }
                              │
3. API validates OTP, marks job status as "verified", and returns file URLs + print settings.
                              │
4. Desktop App spools each file to the local printer:
   - Sets copy count (no_of_copies)
   - Sets color mode (is_color_print)
   - Sets page range (printed_pages & specific_pages)
                              │
5. Physical printer outputs documents.
                              │
6. Desktop App: POST /api/v1/print/complete { doc_no: 912938 }
   (Marks the job as completed with completed_at timestamp).
                              │
7. Optional: POST /api/v1/print/delete { doc_no: 912938 }
   (Purges files from server disk storage to save space).
```

### Code Example (Node.js / Electron)

```javascript
import axios from 'axios';
import fs from 'fs';
import path from 'path';

const API_BASE = 'https://printsecure.shop/api/v1';

async function processCustomerJob(docNo, otp, selectedPrinter) {
    // 1. Verify 4-digit OTP
    const { data } = await axios.post(`${API_BASE}/print/verify-otp`, {
        doc_no: Number(docNo),
        otp: String(otp)
    });

    if (data.status !== 'success') {
        throw new Error(data.message || 'OTP verification failed');
    }

    const { doc_no, files } = data.data;
    console.log(`Verified job #${docNo}. Processing ${files.length} file(s)...`);

    // 2. Process each file according to its settings
    for (const file of files) {
        console.log(`Printing: ${file.filename}`);
        console.log(`  Copies: ${file.no_of_copies}`);
        console.log(`  Color: ${file.is_color_print ? 'Color' : 'Monochrome'}`);
        console.log(`  Pages: ${file.printed_pages} (${file.specific_pages || 'all'})`);

        // Download verified document
        const response = await axios.get(file.filepath, { responseType: 'arraybuffer' });
        const tempPath = path.join('/tmp', file.filename);
        fs.writeFileSync(tempPath, response.data);

        // Send to local printer spooler (or use Electron silent printing)
    }

    // 3. Mark job completed
    await axios.post(`${API_BASE}/print/complete`, { doc_no: Number(docNo) });
    console.log(`Job #${docNo} marked as completed!`);
}
```

### Code Example (Python Print Agent)

```python
import requests

API_BASE = "https://printsecure.shop/api/v1"

def print_job(doc_no: int, otp: str):
    # 1. Verify OTP
    res = requests.post(f"{API_BASE}/print/verify-otp", json={
        "doc_no": doc_no,
        "otp": otp
    })
    data = res.json()
    if data.get("status") != "success":
        print("Error:", data.get("message"))
        return

    job = data["data"]
    for file in job["files"]:
        print(f"Spooling {file['filename']} ({file['no_of_copies']} copies, Color: {file['is_color_print']})")
        file_bytes = requests.get(file["filepath"]).content
        # spool_to_cups_or_win32print(file_bytes, file)

    # 2. Mark completed
    requests.post(f"{API_BASE}/print/complete", json={"doc_no": doc_no})
```

---

## REST API Reference (v1)

Base URL: `/api/v1` (also accessible at root `/print/*`)

### 1. Upload Documents & Settings
**`POST /api/v1/print/upload`**

Uploads documents and attaches individual print settings.

**Content-Type:** `multipart/form-data`

| Parameter | Type | Required | Description |
|---|---|---|---|
| `files[]` | File[] | Yes | Array of files (PDF, DOC, DOCX, JPG, JPEG, PNG). Max 10MB each. |
| `shop_uuid` | string | Optional | Target Xerox shop UUID. Defaults to primary shop if omitted. |
| `settings` | JSON string / Array | Optional | Per-file settings array matching `files[]` indexes. |

**Success Response (200 OK):**
```json
{
  "success": true,
  "print_job": {
    "id": 53,
    "job_uuid": "550e8400-e29b-41d4-a716-446655440000",
    "doc_no": 912938,
    "status": "pending",
    "total_copies": 3,
    "total_pages": 14,
    "total_cost": 75.00,
    "is_color": true,
    "attachments": [...]
  }
}
```

---

### 2. Confirm Payment
**`POST /api/v1/print/pay`**

Confirms customer payment, sets status to `paid`, and generates the 4-digit collection OTP.

**Payload:**
```json
{
  "print_job_id": 53,
  "payment_method": "cash"
}
```

**Success Response (200 OK):**
```json
{
  "status": "success",
  "message": "Payment successful!",
  "otp": 5594,
  "doc_no": 912938,
  "print_job": {
    "id": 53,
    "job_uuid": "550e8400-e29b-41d4-a716-446655440000",
    "doc_no": 912938,
    "status": "paid",
    "otp_expires_at": "2026-12-02T02:00:00.000000Z"
  }
}
```

---

### 3. Verify OTP & Retrieve Print Files
**`POST /api/v1/print/verify-otp`**

Used by the desktop app or counter staff. Validates the 4-digit OTP, transitions status to `verified`, and returns download URLs alongside file-by-file print parameters.

**Payload (Supports either `doc_no` or `print_job_uuid`):**
```json
{
  "doc_no": 912938,
  "otp": "5594"
}
```
*or*
```json
{
  "print_job_uuid": "550e8400-e29b-41d4-a716-446655440000",
  "otp": "5594"
}
```

**Success Response (200 OK):**
```json
{
  "status": "success",
  "message": "OTP verified successfully!",
  "data": {
    "print_job_uuid": "550e8400-e29b-41d4-a716-446655440000",
    "doc_no": 912938,
    "status": "verified",
    "shop_id": 1,
    "total_copies": 3,
    "total_pages": 14,
    "total_cost": 75.00,
    "is_color": true,
    "files": [
      {
        "id": 105,
        "filename": "project_report.pdf",
        "filepath": "https://printsecure.shop/storage/print-jobs/550e8400.../project_report.pdf",
        "no_of_copies": 2,
        "is_color_print": false,
        "printed_pages": "all",
        "specific_pages": null,
        "total_pages": 10,
        "total_cost": "50.00"
      },
      {
        "id": 106,
        "filename": "chart_presentation.pdf",
        "filepath": "https://printsecure.shop/storage/print-jobs/550e8400.../chart_presentation.pdf",
        "no_of_copies": 1,
        "is_color_print": true,
        "printed_pages": "specific",
        "specific_pages": "1-3, 5",
        "total_pages": 4,
        "total_cost": "25.00"
      }
    ]
  }
}
```

---

### 4. Lookup Print Job Status
**`GET /api/v1/print/status/{doc_no}`** *or* **`POST /api/v1/print/lookup`**

Check job status without supplying the OTP.

**Response (200 OK):**
```json
{
  "status": "success",
  "data": {
    "job_uuid": "550e8400-e29b-41d4-a716-446655440000",
    "doc_no": 912938,
    "status": "paid",
    "shop": {
      "id": 1,
      "name": "Central Print Shop",
      "uuid": "e7c31e7a-..."
    },
    "total_pages": 14,
    "total_copies": 3,
    "total_cost": "75.00",
    "is_color": true,
    "attachments_count": 2,
    "created_at": "2026-12-01T02:00:00.000000Z",
    "otp_expires_at": "2026-12-02T02:00:00.000000Z"
  }
}
```

---

### 5. Mark Job as Completed
**`POST /api/v1/print/complete`**

Call this endpoint after physical printer spooling finishes.

**Payload:**
```json
{
  "doc_no": 912938
}
```

**Response (200 OK):**
```json
{
  "status": "success",
  "message": "Print job marked as completed successfully.",
  "data": {
    "job_uuid": "550e8400-e29b-41d4-a716-446655440000",
    "doc_no": 912938,
    "status": "completed",
    "completed_at": "2026-12-01T02:35:00.000000Z"
  }
}
```

---

### 6. Delete Print Job & Clean Storage
**`POST /api/v1/print/delete`** *or* **`POST /delete-print-job`**

Purges uploaded physical files from storage disk and marks `removed_at = now()`.

**Payload:**
```json
{
  "doc_no": 912938
}
```

**Response (200 OK):**
```json
{
  "status": "success",
  "message": "Print job and associated files deleted successfully."
}
```

---

### 7. Configure Printout Cost Rates
**`PUT /api/v1/shops/{id}/pricing`** *or* **`POST /api/v1/shops/{id}/pricing`**

Allows admin or desktop client to configure per-page printout rates for a specific shop.

**Payload:**
```json
{
  "normal_print_price": 2.00,
  "color_print_price": 10.00,
  "double_sided_print_price": 1.50
}
```

| Field | Type | Required | Description |
|---|---|---|---|
| `normal_print_price` | numeric (min: 0) | Yes | Black & White per-page rate in ₹ |
| `color_print_price` | numeric (min: 0) | Yes | Full Color per-page rate in ₹ |
| `double_sided_print_price` | numeric (min: 0) | Yes | Double-sided / duplex rate in ₹ |

**Success Response (200 OK):**
```json
{
  "status": "success",
  "message": "Print pricing configuration updated successfully.",
  "shop": {
    "id": 1,
    "name": "Central Print Shop",
    "normal_print_price": "2.00",
    "color_print_price": "10.00",
    "double_sided_print_price": "1.50"
  }
}
```

---

## Database Schema Updates

### Attachments Table (`attachments`)
Added dedicated columns in migration `2026_11_30_151912_add_settings_columns_to_attachments_table.php`:

| Column | Type | Default | Description |
|---|---|---|---|
| `no_of_copies` | `unsignedInteger` | `1` | Copies count multiplier per file |
| `is_color_print` | `boolean` | `false` | True for full color, false for B&W |
| `printed_pages` | `string(30)` | `'all'` | `'all'`, `'odd'`, `'even'`, or `'specific'` |
| `specific_pages` | `string` | `NULL` | Formatted page list/ranges (e.g. `1-3, 5`) |
| `total_pages` | `unsignedInteger` | `1` | Calculated total physical pages for this file |
| `total_cost` | `decimal(8,2)` | `NULL` | Calculated cost for this file in ₹ |

### Print Jobs Table (`print_jobs`)
| Column | Type | Description |
|---|---|---|
| `completed_at` | `timestamp` | Set when the physical printing concludes |
| `removed_at` | `timestamp` | Set when storage files are purged |

---

## Tech Stack

- **Backend Framework:** Laravel 12 (PHP 8.2+)
- **Frontend Architecture:** Svelte 5 + Inertia.js v2
- **Styling:** Tailwind CSS v4, DaisyUI v5
- **Desktop Client:** Electron 34, React 18, Tailwind CSS v4
- **Icons:** Lucide Icons (`lucide-svelte`, `lucide-react`)
- **Notifications:** `svelte-french-toast`
- **Testing:** Pest PHP Framework v4 (58 passing tests, 306 assertions)
- **Database:** MySQL / PostgreSQL / SQLite

---

## Installation & Setup

### 1. Backend Application (Laravel + Svelte)

```bash
# 1. Clone repository
git clone https://github.com/gnanasekaran08/printsecure.git
cd printsecure

# 2. Install dependencies
composer install
npm install

# 3. Environment configuration
cp .env.example .env
php artisan key:generate

# 4. Run database migrations & seeders
php artisan migrate --seed

# 5. Build frontend production assets
npm run build
```

#### Running Locally
```bash
# Terminal 1: Laravel backend server
php artisan serve

# Terminal 2: Vite development server
npm run dev

# Or with Laravel Herd:
# Access at https://printorox.test
```

### 2. Desktop Counter App (Electron)

```bash
# 1. Clone desktop repository
git clone https://github.com/gnanasekaran08/printsecure_desk.git
cd printsecure_desk

# 2. Install dependencies
npm install

# 3. Launch desktop app
npm start

# Or run with live Vite reload:
npm run dev

# Package standalone macOS (.dmg) / Windows installer:
npm run dist
```

---

## Testing

Run the full Pest PHP test suite (53 tests covering settings, upload flow, OTP validation, and admin dashboard):

```bash
# Run all tests
php artisan test --compact

# Filter for print settings or dashboard suites
php artisan test --compact --filter=PrintUploadSettingsTest
php artisan test --compact --filter=PrintJobsListTest
php artisan test --compact --filter=DashboardTest
```

---

## Code Quality

```bash
# Format modified PHP files with Laravel Pint
vendor/bin/pint --dirty --test

# Fix formatting automatically
vendor/bin/pint --dirty

# Build and verify frontend production bundles
npm run build
```

---

## License

MIT License.
