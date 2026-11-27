# Bella Vista Oasis - Project Structure (Clean)

## Root Directory
```
Bella-Vista-Oasis/
├── .claude/              # Claude Code config (auto-generated)
├── .git/                 # Git repository
├── .vscode/              # VS Code settings
├── Admin/                # Admin portal
├── customer/             # Customer portal
├── database/             # Database SQL files
├── uploads/              # Uploaded files (rooms)
├── index.php             # Entry point (redirects to customer/)
└── README.md             # Documentation
```

## Admin Portal (`Admin/`)
```
Admin/
├── index.php                 # Dashboard redirect
├── dashboard.php             # Main dashboard
├── appointments.php          # Appointment management
├── appointment-calendar.php  # Calendar view
├── customers.php             # Customer management
├── therapist-assignment.php  # Therapist assignment
├── room-management.php       # Room management
├── qr-checkin.php            # QR check-in scanner
├── memberships.php           # Memberships & loyalty
├── reports.php               # Reports & analytics
├── analytics.php             # Analytics
├── services.php              # Service management
├── settings.php              # System settings
├── payment-proof.php         # Payment proof viewer
├── payment-receipt.php       # Payment receipt
├── payments.php              # Payment management
├── account-settings.php      # Admin account settings
├── sync-loyalty.php          # Loyalty sync endpoint
├── api/                      # REST API endpoints (38 files)
├── auth/                     # Auth pages (login, logout, reset)
├── config/
│   └── database.php          # DB connection
├── includes/                 # Shared PHP libraries (25 files)
│   ├── booking-rules.php     # Core booking validation
│   ├── membership-data.php   # Loyalty/membership logic
│   ├── payment-verification.php
│   ├── billing-data.php
│   ├── therapists-data.php
│   ├── therapists-group.php  # Multi-therapist support
│   └── smart-assignment.php
├── assets/
│   ├── css/                  # 25 CSS files
│   ├── js/                   # 20 JS files + vendor
│   ├── fonts/                # CalmSerif.otf
│   ├── icons/                # SVG icons
│   ├── images/               # Banner, room photos
│   └── uploads/              # Customer photos, payment QR, rewards
└── storage/
    └── payment-proofs/       # Payment screenshots (year/month)
```

## Customer Portal (`customer/`)
```
customer/
├── index.php                 # Redirect to landing
├── landing.php               # Public landing page
├── login.php                 # Login
├── register.php              # Registration
├── forgot-password.php       # Password reset request
├── reset-password.php        # Password reset form
├── logout.php                # Logout
├── services.php              # Service listing
├── book-appointment.php      # Booking flow (5 steps)
├── booking-confirmation.php  # Booking success
├── dashboard.php             # Customer dashboard
├── loyalty-rewards.php       # Membership & rewards
├── qr-checkin.php            # QR check-in pass
├── qr-pass-download.php      # Download QR pass
├── payment.php               # Payment selection
├── payment-proof.php         # Upload payment proof
├── payments.php              # Payment history
├── help-support.php          # Help page
├── appointment-process.php   # Cancel/reschedule
├── api/                      # Customer API (3 files)
├── auth/                     # Auth processors (16 files)
├── config/
│   └── database.php          # DB connection (extends Admin)
├── includes/                 # Shared PHP libraries (10 files)
│   ├── booking-bridge.php    # Shares Admin booking logic
│   ├── loyalty-data.php      # Customer loyalty logic
│   ├── dashboard-data.php
│   └── qr-pass.php
└── assets/
    ├── css/                  # 20 CSS files
    ├── js/                   # 15 JS files
    ├── fonts/                # CalmSerif.otf
    └── images/               # Hero, room photos
```

## Database (`database/`)
```
database/
└── bella_vista_oasis_CLEAN_2026-11-27.sql   # Clean import (1006 lines, 43 tables)
```

## Uploads (`uploads/`)
```
uploads/
└── rooms/              # Room images (referenced by room_details.image_path)
```

## Key Architecture Notes

### Shared Logic
- **Admin `booking-rules.php`** → Used by both portals via `customer/includes/booking-bridge.php`
- **Admin `membership-data.php`** → Loyalty logic shared via API
- **Admin `therapist-group.php`** → Multi-therapist support (`appointment_therapists` table)

### Session Isolation
- **Admin**: `BVO_ADMIN_SESSION` cookie, path `/bella-vista-oasis/admin`
- **Customer**: `BVO_CUSTOMER_SESSION` cookie, path `/bella-vista-oasis/customer`

### Database
- **43 tables** covering: admins, customers, appointments, services, rooms, therapists, loyalty, payments, check-ins, settings
- **Clean import**: `database/bella_vista_oasis_CLEAN_2026-11-27.sql`

### Entry Points
- **Admin**: `http://localhost/bella-vista-oasis/admin/` → login → dashboard
- **Customer**: `http://localhost/bella-vista-oasis/customer/` → landing → login/register