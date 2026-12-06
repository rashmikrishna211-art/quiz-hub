# Q//LAB — Practice & Concept Hub

An interactive, topic-based practice portal for **Web Technologies**, **CS Core**, and custom study topics featuring timed quiz sessions, instant option feedback, resource-based question generation, server-side grading in PHP, and persistent score tracking in MySQL.

## Features

- **Distraction-Free Studio UI:** High-contrast warm paper/charcoal interface with responsive card layout, live countdown bar, and instant option lock-in feedback.
- **Resource Importer & Question Generator:** Generate and save multiple-choice questions directly from `.csv`, `.txt`, `.md`, `.docx`, `.pdf` files, pasted `Term: Definition` study notes, or custom topic prompts (via Gemini API with an offline key-value fallback).
- **Dynamic Topic Synchronization:** Newly generated or imported topics automatically populate the session setup dropdown.
- **Reader & Display Controls:** Quick toggles for font scaling (`A / A+`) and surface contrast (`Desk Tone`), plus pre-submission confirmation for unanswered questions.
- **Client/Server Separation:**
  - **Frontend (`quiz.html`, `quiz.css`, `app.js`):** Handles topic/duration setup, resource uploads, countdown state, question navigation, and asynchronous `fetch()` calls.
  - **Backend (`api/*.php`):** Serves topic-filtered questions without exposing answer keys, parses/generates new questions from study resources, grades submitted attempts on the server, and records results in MySQL.
- **Leaderboard & Attempt History:** Tracks player name, topic, score, total questions, and completion time across sessions.

## Project Structure

```text
quiz-hub/
├── quiz.html                   # Main application shell (Setup, Import/Generate, Quiz, Summary, Leaderboard)
├── quiz.css                    # Warm lab styling, themes, and responsive layout
├── app.js                      # Timer logic, state management, resource upload, and Fetch API integration
├── api/
│   ├── db.php                  # Local MySQL connection config (excluded via .gitignore)
│   ├── questions.php           # Serves topic-filtered questions (without answer keys) and distinct topic list
│   ├── generate_questions.php  # Extracts text from files/notes/prompts and inserts generated MCQs into MySQL
│   ├── submit_attempt.php      # Grades attempts server-side and inserts into MySQL
│   └── leaderboard.php         # Retrieves top and recent attempts
└── README.md
