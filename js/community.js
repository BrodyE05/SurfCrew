var dialog = document.getElementById("post-dialog");

document.getElementById("open-post").addEventListener("click", function () {
  dialog.showModal();
});

document.getElementById("close-post").addEventListener("click", function () {
  dialog.close();
});

document.getElementById("cancel-post").addEventListener("click", function () {
  dialog.close();
});

// Clicking the dark area outside the box also closes it
dialog.addEventListener("click", function (e) {
  if (e.target === dialog) {
    dialog.close();
  }
});

var sort = document.querySelector("select.sort");
if (sort && sort.form) {
  sort.addEventListener("change", function () {
    sort.form.submit();
  });
}