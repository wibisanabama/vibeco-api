# Original User Request

## Initial Request — 2026-07-02T13:39:19+07:00

Build a premium landing page for **SmartClean** — a school-based AI-powered piket cleanliness management system at SMKN 1 Cianjur. The landing page serves as the public-facing entry point at `smartclean.smkn1cianjur.sch.id` where students and teachers can download the mobile apps (APK), and admins can navigate to the admin login panel.

Working directory: `c:\Users\wibis\Documents\Code\Project\vibeco-api`
Integrity mode: development

## Context

This is an existing Laravel API project (`vibeco-api`). The landing page should be implemented as a **Blade template** (`resources/views/welcome.blade.php`) served at route `/`. The project already has an admin panel at `/admin/login`. The existing `welcome.blade.php` file should be overwritten with the new landing page. Inline CSS and JS are acceptable — no external frontend build tools required.

The SmartClean ecosystem consists of:
- **SmartClean Siswa** — Flutter app for students (piket submission, AI waste scanner, leaderboard)
- **SmartClean Guru** — Flutter app for teachers (piket verification, schedule management, class monitoring)
- **SmartClean API** — Laravel backend powering both apps
- **Admin Panel** — Web-based admin dashboard at `/admin/login`

The domain is: `smartclean.smkn1cianjur.sch.id`

## Requirements

### R1. Premium Visual Design
The landing page must have a **modern, premium** aesthetic: dark mode base, glassmorphism effects, smooth CSS animations, and a green gradient color scheme consistent with SmartClean's emerald/green branding. It must be fully responsive (mobile, tablet, desktop). The design should impress at first glance — no generic or plain layouts.

### R2. Complete Page Sections
The landing page must include the following sections in order:
1. **Hero Section** — Bold headline, compelling tagline about SmartClean, and two prominent download buttons (one for "Download Aplikasi Siswa" and one for "Download Aplikasi Guru"). Download links should point to `/downloads/smartclean-siswa.apk` and `/downloads/smartclean-guru.apk` respectively.
2. **Fitur Unggulan (Key Features)** — Showcase 4-6 main features of SmartClean (e.g., AI Waste Scanner, Piket Schedule Management, Real-time Leaderboard, Teacher Verification, Praba AI Chatbot, Class Monitoring).
3. **Screenshot/Mockup App** — Visual preview of the mobile apps displayed in phone-frame mockups. Use placeholder images or generated mockups if real screenshots aren't available.
4. **Tentang SmartClean (About)** — Brief description of the project, its purpose (school cleanliness management via AI), and the school (SMKN 1 Cianjur).
5. **Footer** — Copyright notice, link to SMKN 1 Cianjur website, and a clearly visible link/button to the **Admin Login** page (`/admin/login`).

### R3. Laravel Integration
The landing page must be a single Blade template file (`resources/views/welcome.blade.php`) that works with the existing Laravel routing (`Route::get('/', ...)`). All CSS and JS should be inline or in the `public/` directory — no npm/webpack build step required. The page must render correctly when served by the Laravel app.

## Acceptance Criteria

### Visual Quality
- [ ] The page uses a dark background with green/emerald gradient accents
- [ ] Glassmorphism effects (frosted glass cards, backdrop-blur) are visible on at least 2 sections
- [ ] At least 3 CSS animations are present (e.g., fade-in on scroll, hover effects, floating elements)
- [ ] The page is fully responsive — no horizontal scroll or broken layout on viewports from 375px to 1920px wide
- [ ] Text is readable with proper contrast ratios against the dark background

### Content Completeness
- [ ] Hero section has a headline, tagline, and two distinct download buttons with correct href values
- [ ] Features section displays at least 4 features with icons and descriptions (in Indonesian / Bahasa)
- [ ] App mockup/screenshot section is present with visual phone-frame previews
- [ ] About section describes SmartClean and SMKN 1 Cianjur
- [ ] Footer includes copyright, school link, and Admin Login link pointing to `/admin/login`

### Technical
- [ ] The file `resources/views/welcome.blade.php` exists and contains the complete landing page
- [ ] The page loads without any 500 errors when accessed via the Laravel route `/`
- [ ] No external CDN dependencies that could break if offline (all assets should be self-contained or use widely available CDNs like Google Fonts)
- [ ] The page contains valid HTML with proper meta tags (title, description, viewport)
- [ ] All text content is in **Bahasa Indonesia**
