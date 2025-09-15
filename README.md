# TrackScore v1 (Symfony Edition) – Legacy Codebase

**TrackScore.online** is a free online leaderboard generator for games, events, competitions, and classrooms.  
This repository contains the original **legacy v1 PHP Symfony codebase** that powered [TrackScore.online](https://trackscore.online) before the migration to Next.js.  
⚠️ This version is archived and not actively maintained.  

👉 **Live project:** [TrackScore.online – Real-time Leaderboards & Scoreboards Generator](https://trackscore.online)

---

## 🚀 About TrackScore
TrackScore lets anyone create and share leaderboards in seconds.  
- No account required to start.  
- Shareable public URLs for participants.  
- Supports games, company challenges, classrooms, events, and more.  

This Symfony-based version is preserved for transparency, reference, and educational purposes.

---

## 📂 Project Structure
- **Symfony Framework 5** (PHP 7.4+)  
- Twig templates for front-end rendering  
- MySQL database support  
- Basic CRUD for leaderboards & scores  
- Early leaderboard sharing mechanism  

---

## 🛠️ Getting Started

### Requirements
- PHP 7.4+  
- Composer  
- MySQL  

### Installation
```bash
git clone https://github.com/YOURUSERNAME/trackscore-v1.git
cd trackscore-v1
composer install
php bin/console doctrine:migrations:migrate
symfony serve
