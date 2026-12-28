const summaryBtn = document.getElementById("tab-summary");
const flashcardsBtn = document.getElementById("tab-flashcards");
const quizBtn = document.getElementById("tab-quiz");

const summarySection = document.getElementById("summary-section");
const flashcardsSection = document.getElementById("flashcards-section");
const quizSection = document.getElementById("quiz-section");

const allTabs = document.querySelectorAll(".tab-btn");
const allPanels = document.querySelectorAll(".study-panel");

function switchTab(activeTab, activePanel) {
  allTabs.forEach(function (tab) {
    tab.classList.remove("active");
  });
  allPanels.forEach(function (panel) {
    panel.classList.add("hidden");
  });
  activeTab.classList.add("active");
  activePanel.classList.remove("hidden");
}

summaryBtn.addEventListener("click", function () {
  switchTab(summaryBtn, summarySection);
});
flashcardsBtn.addEventListener("click", function () {
  switchTab(flashcardsBtn, flashcardsSection);
});
quizBtn.addEventListener("click", function () {
  switchTab(quizBtn, quizSection);
});

const flashcardCounter = document.getElementById("flashcard-counter");
const flashcardQuestion = document.getElementById("flashcard-question");
const flashcardAnswer = document.getElementById("flashcard-answer");
const prevCardBtn = document.getElementById("prev-card-btn");
const flipCardBtn = document.getElementById("flip-card-btn");
const nextCardBtn = document.getElementById("next-card-btn");
const flashcardBack = document.querySelector(".flashcard-back");

if (flashcardsData.length > 0 && flipCardBtn) {
  let currentIndex = 0;

  function showCard() {
    flashcardQuestion.textContent = flashcardsData[currentIndex].question;
    flashcardAnswer.textContent = flashcardsData[currentIndex].answer;
    flashcardCounter.textContent = `البطاقة ${currentIndex + 1} من ${flashcardsData.length}`;
    flashcardBack.classList.add("hidden");
  }

  flipCardBtn.addEventListener("click", function () {
    flashcardBack.classList.toggle("hidden");
  });

  nextCardBtn.addEventListener("click", function () {
    if (currentIndex < flashcardsData.length - 1) {
      currentIndex++;
      showCard();
    }
  });

  prevCardBtn.addEventListener("click", function () {
    if (currentIndex > 0) {
      currentIndex--;
      showCard();
    }
  });

  showCard();
}

const quizForm = document.getElementById("quiz-form");
const quizScore = document.getElementById("quiz-score");
const retryQuizBtn = document.getElementById("retry-quiz-btn");

if (quizForm) {
  const submitBtn = quizForm.querySelector('button[type="submit"]');

  function clearQuizFeedback() {
    quizForm.querySelectorAll(".quiz-question").forEach(function (fieldset) {
      fieldset.classList.remove("is-correct", "is-wrong");
    });
    quizForm.querySelectorAll(".option-correct, .option-wrong").forEach(function (el) {
      el.classList.remove("option-correct", "option-wrong");
    });
    quizForm.querySelectorAll('input[type="radio"]').forEach(function (input) {
      input.disabled = false;
    });
    if (submitBtn) {
      submitBtn.disabled = false;
    }
  }

  quizForm.addEventListener("submit", function (event) {
    event.preventDefault();
    clearQuizFeedback();

    const questions = quizForm.querySelectorAll(".quiz-question");
    let score = 0;

    questions.forEach(function (fieldset) {
      const correct = (fieldset.dataset.correct || "").trim().toLowerCase();
      const selected = fieldset.querySelector('input[type="radio"]:checked');
      const isRight = Boolean(selected && selected.value.trim().toLowerCase() === correct);

      if (isRight) {
        score++;
        fieldset.classList.add("is-correct");
      } else {
        fieldset.classList.add("is-wrong");
      }

      fieldset.querySelectorAll('input[type="radio"]').forEach(function (input) {
        const val = input.value.trim().toLowerCase();
        const label =
          input.closest("label") ||
          (input.id ? fieldset.querySelector(`label[for="${input.id}"]`) : null);

        if (label) {
          if (val === correct) {
            label.classList.add("option-correct");
          } else if (selected === input) {
            label.classList.add("option-wrong");
          }
        }

        if (retryQuizBtn) {
          input.disabled = true;
        }
      });
    });

    const total = questions.length;
    const percent = total > 0 ? Math.round((score / total) * 100) : 0;
    if (quizScore) {
      quizScore.textContent = `نتيجتك هي ${score} من ${total} (${percent}%)`;
    }

    if (submitBtn && retryQuizBtn) {
      submitBtn.disabled = true;
    }
  });

  if (retryQuizBtn) {
    retryQuizBtn.addEventListener("click", function () {
      quizForm.reset();
      clearQuizFeedback();
      if (quizScore) {
        quizScore.textContent = "";
      }
    });
  }
}
const reanalyzeForm = document.getElementById("reanalyze-form");
const reanalyzeBtn = document.getElementById("reanalyze-btn");
const reanalyzeStatus = document.getElementById("reanalyze-status");

if (reanalyzeForm && reanalyzeBtn && reanalyzeStatus) {
  let isReanalyzing = false;

  reanalyzeForm.addEventListener("submit", function (event) {
    event.preventDefault();
    if (isReanalyzing) {
      return;
    }
    isReanalyzing = true;

    reanalyzeBtn.disabled = true;
    reanalyzeBtn.textContent = "جاري إعادة التحليل...";
    reanalyzeStatus.textContent = "جاري التحليل بالذكاء الاصطناعي، يرجى الانتظار...";

    setTimeout(function () {
      reanalyzeForm.submit();
    }, 0);
  });

  window.addEventListener("pageshow", function () {
    isReanalyzing = false;
    reanalyzeBtn.disabled = false;
    reanalyzeBtn.textContent = "إعادة التحليل بالذكاء الاصطناعي";
    reanalyzeStatus.textContent = "";
  });
}
