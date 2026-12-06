(() => {
  const els = {
    setupPanel: document.getElementById("setupPanel"),
    importPanel: document.getElementById("importPanel"),
    quizPanel: document.getElementById("quizPanel"),
    resultPanel: document.getElementById("resultPanel"),
    boardPanel: document.getElementById("boardPanel"),
    playerName: document.getElementById("playerName"),
    topicSelect: document.getElementById("topicSelect"),
    durationSelect: document.getElementById("durationSelect"),
    startBtn: document.getElementById("startBtn"),
    importBtn: document.getElementById("importBtn"),
    backFromImportBtn: document.getElementById("backFromImportBtn"),
    genTopic: document.getElementById("genTopic"),
    genCount: document.getElementById("genCount"),
    genFile: document.getElementById("genFile"),
    genText: document.getElementById("genText"),
    runGenerateBtn: document.getElementById("runGenerateBtn"),
    genStatus: document.getElementById("genStatus"),
    qCounter: document.getElementById("qCounter"),
    qTopic: document.getElementById("qTopic"),
    timerText: document.getElementById("timerText"),
    timerFill: document.getElementById("timerFill"),
    qPrompt: document.getElementById("qPrompt"),
    optionsList: document.getElementById("optionsList"),
    instantFeedback: document.getElementById("instantFeedback"),
    prevBtn: document.getElementById("prevBtn"),
    nextBtn: document.getElementById("nextBtn"),
    submitBtn: document.getElementById("submitBtn"),
    scoreBanner: document.getElementById("scoreBanner"),
    reviewList: document.getElementById("reviewList"),
    retryBtn: document.getElementById("retryBtn"),
    boardBtn: document.getElementById("boardBtn"),
    backFromBoardBtn: document.getElementById("backFromBoardBtn"),
    boardRows: document.getElementById("boardRows"),
    fontBtn: document.getElementById("fontBtn"),
    themeBtn: document.getElementById("themeBtn")
  };

  let questions = [];
  let index = 0;
  let answers = {}; // { [questionId]: optionIndex }
  let totalSec = 180;
  let leftSec = 180;
  let timerId = null;

  const panels = [
    els.setupPanel,
    els.importPanel,
    els.quizPanel,
    els.resultPanel,
    els.boardPanel
  ].filter(Boolean);

  const showPanel = panel => {
    panels.forEach(p => p.classList.add("hidden"));
    if (panel) panel.classList.remove("hidden");
  };

  const formatClock = sec => {
    const s = Math.max(0, sec);
    return `${String(Math.floor(s / 60)).padStart(2, "0")}:${String(s % 60).padStart(2, "0")}`;
  };

  const syncTopicsDropdown = topics => {
    if (!Array.isArray(topics) || !els.topicSelect) return;
    const current = els.topicSelect.value || "All";
    const merged = Array.from(new Set(["All", "Web Tech", "CS Core", ...topics.filter(Boolean)]));
    els.topicSelect.innerHTML = "";
    merged.forEach(t => {
      const opt = document.createElement("option");
      opt.value = t;
      opt.textContent = t === "All" ? "All Topics" : t;
      els.topicSelect.appendChild(opt);
    });
    els.topicSelect.value = merged.includes(current) ? current : "All";
  };

  async function refreshTopics() {
    try {
      const res = await fetch("api/questions.php?topic=All");
      const data = await res.json();
      if (Array.isArray(data.topics)) syncTopicsDropdown(data.topics);
    } catch (_) {
      // Keep default options if offline or uninitialized
    }
  }

  refreshTopics();

  els.fontBtn?.addEventListener("click", () => {
    document.body.dataset.font = document.body.dataset.font === "lg" ? "md" : "lg";
  });

  els.themeBtn?.addEventListener("click", () => {
    document.body.dataset.theme = document.body.dataset.theme === "slate" ? "warm" : "slate";
  });

  els.importBtn?.addEventListener("click", () => {
    clearInterval(timerId);
    if (els.genStatus) els.genStatus.classList.add("hidden");
    showPanel(els.importPanel);
  });

  els.backFromImportBtn?.addEventListener("click", () => {
    refreshTopics();
    showPanel(els.setupPanel);
  });

  els.runGenerateBtn?.addEventListener("click", async () => {
    const fd = new FormData();
    const chosenTopic = (els.genTopic?.value || "").trim() || "General";
    fd.append("topic", chosenTopic);
    fd.append("count", els.genCount?.value || "6");
    fd.append("source_text", els.genText?.value || "");
    if (els.genFile?.files?.[0]) {
      fd.append("resource_file", els.genFile.files[0]);
    }

    if (els.genStatus) {
      els.genStatus.classList.remove("hidden");
      els.genStatus.textContent = "Processing resource and generating questions...";
    }

    try {
      const res = await fetch("api/generate_questions.php", { method: "POST", body: fd });
      const data = await res.json();
      if (!els.genStatus) return;
      if (data.error) {
        els.genStatus.textContent = `Error: ${data.error}`;
      } else {
        els.genStatus.textContent = `Added ${data.inserted} question(s) under "${data.topic}".`;
        await refreshTopics();
      }
    } catch (err) {
      if (els.genStatus) {
        els.genStatus.textContent = `Request failed: ${err.message}`;
      }
    }
  });

  els.startBtn?.addEventListener("click", async () => {
    const topic = els.topicSelect.value;
    totalSec = Number(els.durationSelect.value);
    leftSec = totalSec;
    answers = {};
    index = 0;

    const res = await fetch(`api/questions.php?topic=${encodeURIComponent(topic)}`);
    const data = await res.json();
    if (Array.isArray(data.topics)) syncTopicsDropdown(data.topics);
    questions = data.questions || [];
    if (!questions.length) {
      alert("No questions found for this topic.");
      return;
    }

    showPanel(els.quizPanel);
    renderQuestion();
    startTimer();
  });

  function startTimer() {
    clearInterval(timerId);
    updateTimerUI();
    timerId = setInterval(() => {
      leftSec -= 1;
      updateTimerUI();
      if (leftSec <= 0) {
        clearInterval(timerId);
        submitAttempt(true);
      }
    }, 1000);
  }

  function updateTimerUI() {
    els.timerText.textContent = formatClock(leftSec);
    els.timerFill.style.width = `${Math.max(0, (leftSec / totalSec) * 100)}%`;
  }

  function renderQuestion() {
    const q = questions[index];
    els.qCounter.textContent = `Question ${index + 1} / ${questions.length}`;
    els.qTopic.textContent = `${q.topic} · ${(q.question_type || "mcq").toUpperCase()}`;
    els.qPrompt.textContent = q.prompt;
    els.optionsList.innerHTML = "";
    els.instantFeedback.classList.add("hidden");

    const picked = answers[q.id];
    q.options.forEach((optText, optIdx) => {
      const btn = document.createElement("button");
      btn.type = "button";
      btn.className = "opt-btn";
      btn.textContent = optText;
      if (picked === optIdx) {
        btn.classList.add("selected");
        showInstantCheck(optIdx, btn);
      }
      btn.addEventListener("click", () => {
        answers[q.id] = optIdx;
        renderQuestion();
      });
      els.optionsList.appendChild(btn);
    });

    els.prevBtn.disabled = index === 0;
    els.nextBtn.disabled = index === questions.length - 1;
  }

  function showInstantCheck(optIdx, btnEl) {
    btnEl.classList.add("selected");
    els.instantFeedback.classList.remove("hidden");
    els.instantFeedback.textContent = `Option ${optIdx + 1} locked in — review or submit when ready.`;
  }

  els.prevBtn?.addEventListener("click", () => {
    if (index > 0) {
      index--;
      renderQuestion();
    }
  });

  els.nextBtn?.addEventListener("click", () => {
    if (index < questions.length - 1) {
      index++;
      renderQuestion();
    }
  });

  els.submitBtn?.addEventListener("click", () => {
    const unanswered = questions.filter(q => answers[q.id] === undefined).length;
    if (unanswered > 0 && !confirm(`You still have ${unanswered} unanswered question(s). Submit anyway?`)) {
      return;
    }
    submitAttempt(false);
  });

  async function submitAttempt(timedOut) {
    clearInterval(timerId);
    const payload = {
      player_name: (els.playerName?.value || "").trim() || "Guest Learner",
      topic: els.topicSelect.value,
      seconds_taken: Math.max(1, totalSec - leftSec),
      answers
    };

    const res = await fetch("api/submit_attempt.php", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify(payload)
    });
    const result = await res.json();

    els.scoreBanner.textContent = `${timedOut ? "Time up! " : ""}Score: ${result.score} / ${result.total} (${result.seconds_taken}s)`;
    els.reviewList.innerHTML = "";

    (result.breakdown || []).forEach((item, i) => {
      const row = document.createElement("div");
      row.className = "review-item";
      row.innerHTML = `
        <div>
          <strong>Q${i + 1}:</strong> ${item.prompt}<br/>
          <small>${item.is_correct ? "Correct" : `Expected: ${item.correct_option}`} — ${item.explanation}</small>
        </div>
        <span>${item.is_correct ? "+1" : "0"}</span>
      `;
      els.reviewList.appendChild(row);
    });

    showPanel(els.resultPanel);
  }

  els.retryBtn?.addEventListener("click", () => {
    refreshTopics();
    showPanel(els.setupPanel);
  });

  els.boardBtn?.addEventListener("click", async () => {
    clearInterval(timerId);
    const res = await fetch("api/leaderboard.php");
    const data = await res.json();
    els.boardRows.innerHTML = "";
    (data.attempts || []).forEach(a => {
      const row = document.createElement("div");
      row.className = "board-row";
      row.innerHTML = `
        <div><strong>${a.player_name}</strong> · <small>${a.topic}</small></div>
        <div><strong>${a.score}/${a.total_questions}</strong> <small>(${a.seconds_taken}s)</small></div>
      `;
      els.boardRows.appendChild(row);
    });
    showPanel(els.boardPanel);
  });

  els.backFromBoardBtn?.addEventListener("click", () => {
    refreshTopics();
    showPanel(els.setupPanel);
  });
})();