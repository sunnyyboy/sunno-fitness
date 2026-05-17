# Sunno Fitness — WordPress Fitness Platform

A custom WordPress-based fitness platform with coach-member management, workout tracking, nutrition logging, and IoT device integration. This repository contains the `wp-content` folder — all custom plugins and themes built for the platform.

## Custom Plugins

| Plugin | Description |
|--------|-------------|
| `sunno-fitness` | Core plugin — user roles, membership, and platform foundation |
| `coach-dashboard` | Coach analytics dashboard with performance metrics |
| `coach-fitness-manager` | Coach-side workout and client management |
| `exercise-editor` | Custom exercise builder and editor |
| `sunnofitness-exercise-manager` | Exercise library management |
| `sunnofitness-exercise-history` | Member exercise history tracking |
| `sunnofitness-workout-shortcodes` | Shortcodes for embedding workout content |
| `sunnofitness-cardbuilder` | Card-based UI builder for workout plans |
| `sunnofitness-navigator` | Custom navigation for the platform |
| `frontend-dashboard` | Member-facing dashboard |
| `frontend-dashboard-pages` | Page templates for the frontend experience |
| `nutrition-tracker` | Nutrition and meal logging for members |
| `esp32` | IoT integration for ESP32 fitness hardware devices |
| `esp32-progress-tracker` | Progress tracking synced from ESP32 devices |

## Tech Stack

- **Platform:** WordPress
- **Language:** PHP
- **Custom Development:** 14 custom plugins
- **IoT:** ESP32 microcontroller integration
- **Other Plugins:** BuddyPress messaging, WP User Manager, Notification system

## Setup

This repo contains only `wp-content`. To run the full site:

1. Install WordPress locally (WP Local / XAMPP)
2. Clone this repo into your WordPress installation's `wp-content` folder
3. Import the database backup (contact project owner)
4. Activate the custom plugins from the WordPress admin panel

## Note

This is a professional client project. Database and media uploads are not included in this repository.
