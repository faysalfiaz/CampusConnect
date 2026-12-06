(function () {
  // dark / light mode
  var btn = document.getElementById("themeToggle");
  if (btn)
    btn.addEventListener("click", function () {
      var cur =
        document.documentElement.getAttribute("data-bs-theme") === "dark"
          ? "light"
          : "dark";
      document.documentElement.setAttribute("data-bs-theme", cur);
      localStorage.setItem("ccp-theme", cur);
    });
  // auto-hide toasts
  document.querySelectorAll(".toast").forEach(function (t) {
    setTimeout(function () {
      t.remove();
    }, 5000);
  });
  // confirm dialogs: <form data-confirm="Are you sure?">
  document.addEventListener("submit", function (e) {
    var m = e.target.getAttribute("data-confirm");
    if (m && !confirm(m)) e.preventDefault();
  });
  // loading state on submit buttons
  document.addEventListener("submit", function (e) {
    if (e.defaultPrevented) return;
    var b = e.submitter;
    if (b && !b.dataset.noLoading) {
      setTimeout(function () {
        b.disabled = true;
      }, 0);
    }
  });
  // AJAX toggles: like / save
  function ajax(url, data) {
    var fd = new FormData();
    for (var k in data) fd.append(k, data[k]);
    fd.append("csrf", window.CCP.csrf);
    return fetch(window.CCP.base + "/" + url, {
      method: "POST",
      body: fd,
      headers: { Accept: "application/json" },
    }).then(function (r) {
      return r.json();
    });
  }
  document.addEventListener("click", function (e) {
    var like = e.target.closest(".like-btn");
    if (like) {
      ajax("api/likes.php", { post_id: like.dataset.id }).then(function (j) {
        if (j.ok) {
          like.classList.toggle("liked", j.liked);
          like.querySelector("i").className =
            "bi bi-heart" + (j.liked ? "-fill" : "");
          like.querySelector(".count").textContent = j.count;
        }
      });
    }
    var hide = e.target.closest(".feed-hide");
    if (hide) {
      e.preventDefault();
      if (
        hide.dataset.action === "remove" &&
        !confirm("Remove this from your feed?")
      )
        return;
      ajax("api/feed-hide.php", {
        type: hide.dataset.type,
        id: hide.dataset.id,
        action: hide.dataset.action,
      }).then(function (j) {
        if (!j.ok) return;
        var card = hide.closest(".post-card");
        if (card) card.remove();
      });
      return;
    }
    var save = e.target.closest(".save-btn");
    if (save) {
      ajax("api/saves.php", { post_id: save.dataset.id }).then(function (j) {
        if (j.ok) {
          save.classList.toggle("saved", j.saved);
          save.querySelector("i").className =
            "bi bi-bookmark" + (j.saved ? "-fill" : "");
        }
      });
    }
    var edit = e.target.closest(".edit-comment");
    if (edit) {
      var nb = prompt("Edit your comment:", edit.dataset.body);
      if (nb !== null && nb.trim()) {
        var f = document.getElementById("editCommentForm");
        f.querySelector("[name=comment_id]").value = edit.dataset.id;
        f.querySelector("[name=body]").value = nb;
        f.submit();
      }
    }
    var rep = e.target.closest(".report-comment");
    if (rep) {
      var r = prompt("Why is this comment inappropriate?");
      if (r && r.trim()) {
        var f2 = document.getElementById("reportCommentForm");
        f2.querySelector("[name=comment_id]").value = rep.dataset.id;
        f2.querySelector("[name=reason]").value = r;
        f2.submit();
      }
    }
  });
})();

(function () {
  // v2 interactions: live filter, validation, password meter, char counter
  // live filter for long tables and lists
  document.querySelectorAll("table.table, .list-group").forEach(function (box) {
    var items = box.matches("table")
      ? box.querySelectorAll("tbody tr")
      : box.querySelectorAll(":scope > .list-group-item");
    if (items.length < 7) return;
    var input = document.createElement("input");
    input.type = "search";
    input.placeholder = "Filter this list…";
    input.className = "form-control form-control-sm live-filter";
    input.setAttribute("aria-label", "Filter this list");
    var host = box.closest(".table-responsive") || box;
    host.parentNode.insertBefore(input, host);
    input.addEventListener("input", function () {
      var t = input.value.toLowerCase();
      items.forEach(function (el) {
        el.style.display =
          el.textContent.toLowerCase().indexOf(t) > -1 ? "" : "none";
      });
    });
  });
  // client-side validation feedback (server still validates everything)
  document.querySelectorAll("form").forEach(function (f) {
    f.addEventListener(
      "submit",
      function (e) {
        if (!f.checkValidity()) {
          e.preventDefault();
          e.stopPropagation();
          f.classList.add("was-validated");
          var bad = f.querySelector(":invalid");
          if (bad) bad.focus();
        }
      },
      true,
    );
  });
  // character counters
  document.querySelectorAll("textarea[maxlength]").forEach(function (t) {
    var c = document.createElement("div");
    c.className = "char-count";
    t.after(c);
    var u = function () {
      c.textContent = t.value.length + " / " + t.maxLength;
    };
    t.addEventListener("input", u);
    u();
  });
})();

document.querySelectorAll("input[type=password]").forEach(function (inp) {
  // eye icon on every password field
  if (inp.parentNode.classList.contains("pw-wrap")) return;
  var w = document.createElement("div");
  w.className = "pw-wrap";
  inp.parentNode.insertBefore(w, inp);
  w.appendChild(inp);
  var b = document.createElement("button");
  b.type = "button";
  b.className = "pw-toggle";
  b.setAttribute("aria-label", "Show or hide password");
  b.innerHTML = '<i class="bi bi-eye"></i>';
  w.appendChild(b);
  b.addEventListener("click", function () {
    var show = inp.type === "password";
    inp.type = show ? "text" : "password";
    b.firstChild.className = "bi bi-eye" + (show ? "-slash" : "");
  });
});

// ===== Notification sound + live badge =====
(function () {
  var bell = document.querySelector('a[href$="notifications.php"]');
  if (!bell || !window.CCP) return; // only on pages where someone is logged in
  var KEY = "ccp-sound",
    ctx = null,
    pending = false;
  function soundOn() {
    return localStorage.getItem(KEY) !== "off";
  }
  function audio() {
    if (!ctx) {
      var AC = window.AudioContext || window.webkitAudioContext;
      if (!AC) return null;
      ctx = new AC();
    }
    return ctx;
  }
  function ding() {
    // two soft notes, made with the browser, no sound file
    var c = audio();
    if (!c) return;
    if (c.state === "suspended" && c.resume) c.resume();
    var t = c.currentTime;
    [
      [880, 0],
      [1318.5, 0.16],
    ].forEach(function (n) {
      var o = c.createOscillator(),
        g = c.createGain();
      o.type = "sine";
      o.frequency.value = n[0];
      g.gain.setValueAtTime(0.0001, t + n[1]);
      g.gain.exponentialRampToValueAtTime(0.35, t + n[1] + 0.02);
      g.gain.exponentialRampToValueAtTime(0.0001, t + n[1] + 0.55);
      o.connect(g);
      g.connect(c.destination);
      o.start(t + n[1]);
      o.stop(t + n[1] + 0.6);
    });
  }
  function play() {
    if (!soundOn()) return;
    var c = audio();
    if (!c) return;
    if (c.state === "running") ding();
    else pending = true; // browsers wait for one click first
  }
  ["click", "keydown", "touchstart"].forEach(function (ev) {
    document.addEventListener(
      ev,
      function () {
        var c = audio();
        if (!c || !c.resume) return;
        c.resume().then(function () {
          if (pending) {
            pending = false;
            ding();
          }
        });
      },
      { passive: true },
    );
  });

  function setBadge(n) {
    var b = bell.querySelector(".badge");
    if (n > 0) {
      if (!b) {
        b = document.createElement("span");
        b.className =
          "position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger";
        bell.appendChild(b);
      }
      b.textContent = n;
    } else if (b) {
      b.remove();
    }
  }
  function ring() {
    if (bell.animate)
      bell.animate(
        [
          { transform: "rotate(0)" },
          { transform: "rotate(-16deg)" },
          { transform: "rotate(16deg)" },
          { transform: "rotate(0)" },
        ],
        { duration: 450, iterations: 3 },
      );
  }

  var badge = bell.querySelector(".badge");
  var last = badge ? parseInt(badge.textContent, 10) || 0 : 0;
  var seen = parseInt(localStorage.getItem("ccp-last-unread") || "0", 10);
  if (last > seen) {
    play();
    ring();
  } // something arrived since the previous page
  localStorage.setItem("ccp-last-unread", last);

  var url =
    String(window.CCP.base || "").replace(/\/$/, "") + "/api/notifications.php";
  function poll() {
    fetch(url, {
      credentials: "same-origin",
      headers: { Accept: "application/json" },
    })
      .then(function (r) {
        return r.ok ? r.json() : null;
      })
      .then(function (d) {
        if (!d || !d.ok) return;
        var n = parseInt(d.unread, 10) || 0;
        if (n > last) {
          play();
          ring();
        }
        last = n;
        setBadge(n);
        localStorage.setItem("ccp-last-unread", n);
      })
      .catch(function () {});
  }
  setInterval(poll, 10000);

  var btn = document.createElement("button"); // sound on/off button next to the bell
  btn.type = "button";
  btn.className = "btn btn-sm btn-outline-secondary";
  btn.title = "Notification sound on/off";
  function paint() {
    btn.innerHTML =
      '<i class="bi bi-volume-' + (soundOn() ? "up" : "mute") + '"></i>';
  }
  paint();
  btn.addEventListener("click", function () {
    localStorage.setItem(KEY, soundOn() ? "off" : "on");
    paint();
    if (soundOn()) ding();
  });
  bell.parentNode.insertBefore(btn, bell);
})();
