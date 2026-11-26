document.addEventListener("DOMContentLoaded", () => {
  const kind = document.querySelector("#jenisLaporan"),
    animal = document.querySelector("#satwaField");
  if (kind && animal) {
    const sync = () =>
      (animal.style.display = kind.value === "penampakan" ? "block" : "none");
    kind.addEventListener("change", sync);
    sync();
  }
  document.querySelectorAll("[data-confirm]").forEach((el) => {
    if (el.tagName === "FORM") {
      el.addEventListener("submit", (ev) => {
        if (!confirm(el.dataset.confirm)) ev.preventDefault();
      });
    } else {
      el.addEventListener("click", (ev) => {
        if (!confirm(el.dataset.confirm)) ev.preventDefault();
      });
    }
  });

  document.querySelectorAll("input[type='file'][data-preview-target]").forEach((input) => {
    input.addEventListener("change", () => {
      const box = document.getElementById(input.dataset.previewTarget);
      if (!box) return;
      box.replaceChildren();
      const file = input.files && input.files[0];
      if (!file) {
        if (input.id !== "fotoBukti") {
          box.textContent = "Preview foto akan muncul di sini";
        }
        return;
      }
      const allowed = ["image/jpeg", "image/png", "image/webp"];
      if (!allowed.includes(file.type)) {
        box.textContent = "Format harus JPG, PNG, atau WebP.";
        input.value = "";
        return;
      }
      const maxMb = parseInt(input.dataset.maxMb || "5", 10);
      if (file.size > maxMb * 1024 * 1024) {
        box.textContent = "Ukuran maksimal " + maxMb + " MB.";
        input.value = "";
        return;
      }
      const img = document.createElement("img");
      img.alt = "Preview foto";
      img.src = URL.createObjectURL(file);
      if (input.id === "fotoBukti") {
        img.style.maxWidth = "220px";
        img.style.maxHeight = "180px";
        img.style.borderRadius = "8px";
        img.style.marginTop = "8px";
      }
      box.appendChild(img);
    });
  });

  document.querySelectorAll(".js-reject-btn").forEach((btn) => {
    btn.addEventListener("click", () => {
      const f = btn.closest("form");
      if (!f) return;
      const a = prompt("Alasan penolakan wajib diisi:");
      if (a && a.trim()) {
        const i = document.createElement("input");
        i.type = "hidden";
        i.name = "alasan_tolak";
        i.value = a.trim();
        f.appendChild(i);
        const h = document.createElement("input");
        h.type = "hidden";
        h.name = "status";
        h.value = "Ditolak";
        f.appendChild(h);
        f.submit();
      }
    });
  });

  document.querySelectorAll(".navdrop-btn").forEach((btn) =>
    btn.addEventListener("click", (ev) => {
      ev.stopPropagation();
      const d = btn.closest(".navdrop");
      const was = d.classList.contains("open");
      document
        .querySelectorAll(".navdrop.open")
        .forEach((x) => x.classList.remove("open"));
      if (!was) d.classList.add("open");
    }),
  );
  document.addEventListener("click", () =>
    document
      .querySelectorAll(".navdrop.open")
      .forEach((x) => x.classList.remove("open")),
  );

  const tip = document.createElement("div");
  tip.className = "map-tip";
  tip.hidden = true;
  document.body.appendChild(tip);
  const placeTip = (x, y) => {
    const w = tip.offsetWidth,
      h = tip.offsetHeight;
    let l = x + 14,
      t = y + 14;
    if (l + w > innerWidth - 8) l = x - w - 14;
    if (t + h > innerHeight - 8) t = y - h - 14;
    tip.style.left = Math.max(8, l) + "px";
    tip.style.top = Math.max(8, t) + "px";
  };
  const showTip = (el, ev) => {
    tip.textContent = el.dataset.tip;
    tip.hidden = false;
    placeTip(ev.clientX, ev.clientY);
  };
  document.addEventListener("mouseover", (ev) => {
    const el = ev.target.closest && ev.target.closest("[data-tip]");
    if (el) showTip(el, ev);
  });
  document.addEventListener("mousemove", (ev) => {
    if (!tip.hidden) placeTip(ev.clientX, ev.clientY);
  });
  document.addEventListener("mouseout", (ev) => {
    if (ev.target.closest && ev.target.closest("[data-tip]")) tip.hidden = true;
  });
  document.addEventListener("click", (ev) => {
    const el = ev.target.closest && ev.target.closest("[data-tip]");
    if (el) showTip(el, ev);
    else tip.hidden = true;
  });

  document.querySelectorAll(".map-filter").forEach((box) => {
    const card = box.closest(".zone-map-card");
    box.addEventListener("click", (ev) => {
      const btn = ev.target.closest("button[data-filter]");
      if (!btn) return;
      const f = btn.dataset.filter;
      box
        .querySelectorAll("button")
        .forEach((b) => b.classList.toggle("active", b === btn));
      card
        .querySelectorAll(".map-dot")
        .forEach((el) =>
          el.classList.toggle("is-dim", f !== "all" && el.dataset.status !== f),
        );
      let visible = 0;
      card.querySelectorAll(".map-report-item").forEach((el) => {
        const hit = f === "all" || el.dataset.status === f;
        el.hidden = !hit;
        if (hit) visible++;
      });
      const empty = card.querySelector(".map-empty");
      if (empty) empty.hidden = visible > 0;
    });
  });
});
