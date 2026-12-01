const faceSvg = (mood, color = "currentColor") => {
  const mouths = {
    great: '<path d="M34 68 Q60 98 86 68"/>',
    good: '<path d="M38 72 Q60 88 82 72"/>',
    neutral: '<path d="M40 78 H80"/>',
    bad: '<path d="M38 86 Q60 66 82 86"/>'
  };
  return `<svg aria-hidden="true" viewBox="0 0 120 120" fill="none" stroke="${color}" stroke-width="6" stroke-linecap="round"><circle cx="60" cy="60" r="50"/><circle cx="42" cy="50" r="4.5" fill="${color}" stroke="none"/><circle cx="78" cy="50" r="4.5" fill="${color}" stroke="none"/>${mouths[mood]}</svg>`;
};

const toast = (message) => {
  let el = document.querySelector(".toast");
  if (!el) {
    el = document.createElement("div");
    el.className = "toast";
    document.body.append(el);
  }
  el.textContent = message;
  el.classList.add("show");
  clearTimeout(window.__toastTimer);
  window.__toastTimer = setTimeout(() => el.classList.remove("show"), 2200);
};

const showThanks = (source) => {
  const shell = source.closest(".survey-shell");
  const thanks = document.querySelector(".thanks-panel[data-inline-thanks]");
  if (!shell || !thanks) return;
  shell.hidden = true;
  thanks.hidden = false;
  setTimeout(() => {
    thanks.hidden = true;
    shell.hidden = false;
  }, 3000);
};

document.addEventListener("DOMContentLoaded", () => {
  document.querySelectorAll("[data-face]").forEach((el) => {
    el.innerHTML = faceSvg(el.dataset.face);
  });
  document.querySelectorAll("[data-answer]").forEach((button) => {
    button.addEventListener("click", () => showThanks(button));
  });
  document.querySelectorAll("[data-toast]").forEach((button) => {
    button.addEventListener("click", () => toast(button.dataset.toast));
  });
  document.querySelectorAll("[data-copy]").forEach((button) => {
    button.addEventListener("click", async () => {
      const value = button.dataset.copy;
      try { await navigator.clipboard.writeText(value); } catch (_) {}
      toast("URLをコピーしました");
    });
  });
  document.querySelectorAll("[data-download-csv]").forEach((button) => {
    button.addEventListener("click", () => {
      const csv = "選択肢,件数,割合\nとても良い,120,40%\n良い,90,30%\nいまいち,60,20%\n悪い,30,10%\n";
      const blob = new Blob(["\ufeff" + csv], { type: "text/csv;charset=utf-8" });
      const link = document.createElement("a");
      link.href = URL.createObjectURL(blob);
      link.download = "survey-results.csv";
      link.click();
      URL.revokeObjectURL(link.href);
      toast("CSVを出力しました");
    });
  });
  document.querySelectorAll("form[data-demo-form]").forEach((form) => {
    form.addEventListener("submit", (event) => {
      event.preventDefault();
      toast("保存しました");
    });
  });
  document.querySelectorAll("[data-add-segment]").forEach((button) => {
    button.addEventListener("click", () => {
      const list = document.querySelector(button.dataset.addSegment);
      const row = document.createElement("div");
      row.className = "segment";
      row.innerHTML = '<input class="input" value="新しい区分"><button class="button small" type="button" data-remove>削除</button>';
      list.append(row);
    });
  });
  document.addEventListener("click", (event) => {
    if (event.target.matches("[data-remove]")) event.target.closest(".segment")?.remove();
  });
});
