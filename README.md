# QOYN — Hybrid AI Educational & Career Readiness Ecosystem 🚀

<p align="center">
  <img src="https://github.com/yousef-yasin/qoyn-platform/blob/main/assets/main-homepage.png" width="100%">
</p>

<p align="center">
AI • NLP • RAG • LLM • Computer Vision • Semantic Matching
</p>

---

# 🌟 About QOYN

QOYN is an advanced AI-powered educational and professional platform designed to bridge the gap between academic education and labor market requirements.

The platform helps students build personalized career pathways through:

* Intelligent skill analysis
* AI-generated projects
* Smart evaluation systems
* Career recommendations
* Job readiness simulations
* AI mentorship systems

QOYN combines multiple Artificial Intelligence paradigms into one integrated ecosystem that improves learning experiences and professional development.

---

# ✨ Why QOYN is Different

Unlike traditional educational platforms, QOYN combines Recommendation Systems, Generative AI, NLP, Computer Vision, Semantic Matching, and AI Evaluation into one integrated intelligent ecosystem.

The platform does not rely on a single chatbot model. Instead, it orchestrates multiple AI components that work together to provide personalized learning, project generation, professional readiness evaluation, and intelligent mentorship.

QOYN acts as an AI orchestration platform where multiple AI paradigms collaborate together inside one workflow.

---

# 🧠 AI Technologies Used

QOYN integrates multiple AI systems including:

* Rule-Based AI
* Knowledge-Based AI
* Generative AI
* NLP (Natural Language Processing)
* Computer Vision
* Semantic Matching
* Retrieval-Augmented Generation (RAG)
* Large Language Models (LLMs)

---

# 🚀 Core Intelligent Systems

## 🎯 Career Recommendation Engine

Analyzes student skills and interests using ONET and ESCO occupational databases to recommend suitable career paths.

## 🤖 AI Project Generator

Generates personalized project ideas, requirements, and technologies based on the student's target role.

## 📊 AI Project Evaluation

Analyzes uploaded projects using:

* Code analysis
* Runtime analysis
* Screenshot analysis
* Computer Vision
* LLM evaluation

## 🧾 CV & Skill Analysis

Evaluates professional readiness and identifies missing skills.

## 💬 AI Mentor Assistant

Provides intelligent personalized guidance using RAG and LLM systems.

## 🏢 Company Dashboard

Allows companies to review students, projects, and analytics.

## 👨‍🎓 Student Dashboard

Tracks learning progress, submissions, evaluations, and achievements.

---

# 🔄 AI Processing Pipeline

```text
Student Input
   ↓
Skill Analysis
   ↓
Semantic Matching
   ↓
Career Recommendation
   ↓
AI Project Generation
   ↓
Project Upload
   ↓
AI Evaluation
   ↓
Readiness Scoring
   ↓
Personalized Feedback
```

---

# 🖥️ Platform Preview

<p align="center">
  <img src="https://github.com/yousef-yasin/qoyn-platform/blob/main/assets/main-homepage.png" width="100%">
</p>

---

# 🏗️ System Architecture

```text
Student / Admin / Company
          ↓
Frontend Interface
HTML + CSS + JavaScript
          ↓
Backend Layer
PHP + FastAPI + Python
          ↓
Database Layer
MySQL + ChromaDB
          ↓
AI Services Layer
Recommendation Engine
Generative AI
AI Mentor
Project Evaluator
CV Analyzer
Job Readiness Simulator
          ↓
Reports & Analytics Dashboard
```

---

# 🛠️ Technologies Used

## Frontend

* HTML5
* CSS3
* JavaScript
* Fetch API
* Local Storage

## Backend

* PHP
* Python
* FastAPI
* Uvicorn

## Database

* MySQL
* ChromaDB

## AI & ML

* Sentence Transformers
* spaCy
* scikit-learn
* Random Forest
* Gemini API
* Ollama
* Llama
* Tesseract OCR
* PyMuPDF
* Playwright
* Judge0

---

# 📂 Project Structure

This repository contains **two separate projects** (frontend and backend of the same platform). Their files are kept apart, each with its own README and `.gitignore`.

```text
qoyn-platform/
│
├── utbn-web/        # Frontend — pages for students, companies and admins (PHP, HTML, CSS, JavaScript)
├── utbn-backend/    # Backend — JSON API (PHP), Python AI service, database schema & migrations
├── assets/          # Images used by this README
├── README.md
└── .gitignore
```

| Project | Folder | Documentation |
|---|---|---|
| Frontend | [`utbn-web/`](utbn-web/) | [`utbn-web/README.md`](utbn-web/README.md) |
| Backend | [`utbn-backend/`](utbn-backend/) | [`utbn-backend/README.md`](utbn-backend/README.md) |

---

# 🚀 Installation

## Clone Repository

```bash
git clone https://github.com/yousef-yasin/qoyn-platform.git
```

## Place the projects in the web root

The frontend calls the backend at the absolute path `/utbn-backend/api`, and pages are served from `/utbn-web/`. Both folders must therefore sit **directly** under the web server root (for example XAMPP `htdocs`), side by side:

```text
htdocs/
├── utbn-web/
└── utbn-backend/
```

Copy (or symlink) `utbn-web/` and `utbn-backend/` from the clone into `htdocs/`.

## Backend setup

Prerequisites: PHP 8+ with the MySQL extension (developed on XAMPP/Windows), a MySQL server, Python 3.10 for the AI service, and optionally a running Judge0 stack.

1. Create a database and import the schema:
   ```bash
   mysql -u <user> -p <database> < utbn-backend/db/schema.sql
   mysql -u <user> -p <database> < utbn-backend/db/seed.sql
   ```
   Apply the files under `utbn-backend/db/migrations/` in order if your schema predates them.
2. Create `utbn-backend/.env` with the variables listed in [`utbn-backend/README.md` → Environment Configuration](utbn-backend/README.md#environment-configuration). `.env` is never committed.
3. Install the AI-service dependencies:
   ```bash
   cd utbn-backend/ai-service
   pip install -r requirements.txt
   ```

## Run

1. Start Apache and MySQL (e.g. via XAMPP).
2. Start the AI service:
   ```bash
   cd utbn-backend/ai-service
   uvicorn app:app --host 127.0.0.1 --port 5006
   ```
3. Ollama must be running locally with `llama3.2:3b` pulled for Phase 2/3 generation and grading. Judge0 is optional.
4. Open `http://localhost/utbn-web/index.php`.

The frontend has no build step (no `npm install` / `composer install`). See each project's README for full details.

> Not included in this repository: user uploads, full database dumps, `.env` files, Python virtual environments, and trained model files (`*.joblib`). These stay local.

---

# 📈 Future Work

* AI Interview Simulation
* Mobile Application
* Multi-Agent AI Systems
* Advanced Analytics Dashboard
* Fine-Tuned Local LLM Models
* Smart Skill Gap Prediction
* Real-Time AI Career Coaching
* Enterprise Recruitment Integration

---

# 👨‍💻 Authors

* Yousef Yasin
* Ruaa Hussin

---

# 🎓 University

Amman Arab University

---

# 👨‍🏫 Supervisor

Lial Alzabin

---

# 📄 License

This project was developed for educational and research purposes.
