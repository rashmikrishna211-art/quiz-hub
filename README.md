# Q//LAB — Mini Quiz & Coding/Concept Practice Hub

An interactive, topic-based practice portal for **Web Technologies** and **CS Core** concepts featuring timed quiz sessions, instant option feedback, accessibility controls, server-side grading in PHP, and persistent score tracking in MySQL.

## Features

- **Distraction-Free Studio UI:** High-contrast warm paper/charcoal interface with responsive card layout, live countdown bar, and instant option lock-in feedback.
- **Reader & Display Controls:** Quick toggles for font scaling (`A / A+`) and surface contrast (`Desk Tone`), plus pre-submission confirmation for unanswered questions.
- **Client/Server Separation:**
  - **Frontend (`quiz.html`, `quiz.css`, `app.js`):** Handles topic/duration setup, countdown state, question navigation, and asynchronous `fetch()` calls.
  - **Backend (`api/*.php`):** Fetches questions without exposing answer keys to the client, grades submitted attempts on the server, and records results in MySQL.
- **Leaderboard & Attempt History:** Tracks player name, topic, score, total questions, and completion time across sessions.

## Project Structure

```text
quiz-hub/
├── quiz.html               # Main application shell (Setup, Quiz, Summary, Leaderboard)
├── quiz.css                # Warm lab styling, themes, and responsive layout
├── app.js                  # Timer logic, state management, and Fetch API integration
├── api/
│   ├── db.php              # Local MySQL connection config (excluded via .gitignore)
│   ├── questions.php       # Serves topic-filtered questions without answer keys
│   ├── submit_attempt.php  # Grades attempts server-side and inserts into MySQL
│   └── leaderboard.php     # Retrieves top and recent attempts
└── README.md
