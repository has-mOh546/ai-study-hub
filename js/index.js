const searchCourses = document.getElementById("search-courses");
const emptyMsg = document.getElementById("empty-courses-msg");
const deleteBtns = document.querySelectorAll(".btn-delete");

searchCourses.addEventListener("input", function () {
  const cards = document.querySelectorAll(".course-card");
  const searchField = searchCourses.value.toLowerCase().trim();
  let visibleCount = 0;
  cards.forEach(function (card) {
    const cardText = card.textContent.toLowerCase();
    if (cardText.includes(searchField)) {
      card.classList.remove("hidden");
      visibleCount++;
    } else {
      card.classList.add("hidden");
    }
  });
  if (visibleCount === 0) {
    emptyMsg.textContent = "لا توجد نتائج مطابقة للبحث!";
  } else {
    emptyMsg.textContent = "";
  }
});
deleteBtns.forEach(function (btn) {
  btn.addEventListener("click", function () {
    const confirmed = confirm("هل انت متأكد من حذف هذه المادة؟");
    if (confirmed) {
      const lectureId = btn.dataset.id;

      fetch("php/delete.php", {
        method: "POST",
        headers: { "Content-Type": "application/x-www-form-urlencoded" },
        body: "id=" + lectureId,
      }).then(function (response) {
        if (response.ok) {
          btn.closest(".course-card").remove();
        }
      });
    }
  });
});
const uploadForm = document.getElementById("upload-form");
const uploadBtn = document.getElementById("upload-btn");
const uploadStatus = document.getElementById("upload-status");

if (uploadForm && uploadBtn && uploadStatus) {
  let isSubmitting = false;

  uploadForm.addEventListener("submit", function (event) {
    if (isSubmitting) {
      event.preventDefault();
      return;
    }
    isSubmitting = true;

    uploadStatus.textContent =
      "جاري رفع الملف وتحليله بالذكاء الاصطناعي، يرجى الانتظار وعدم إغلاق الصفحة...";

    setTimeout(function () {
      uploadBtn.disabled = true;
      uploadBtn.textContent = "جاري الرفع والتحليل...";
    }, 0);
  });

  window.addEventListener("pageshow", function () {
    isSubmitting = false;
    uploadBtn.disabled = false;
    uploadBtn.textContent = "رفع وتحليل بالذكاء الاصطناعي";
    uploadStatus.textContent = "";
  });
}


