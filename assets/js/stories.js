(function () {
  var DURATION = 4500;
  var stories = [];
  var mine = [];
  var state = { items: [], index: 0, slide: 0, timer: null, paused: false };

  function onReady(fn) {
    if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", fn);
    else fn();
  }

  function $(sel, root) { return (root || document).querySelector(sel); }

  function mineStory() {
    if (!mine.length || !window.Social) return null;
    var me = Social.currentUser();
    return {
      id: "me",
      username: me.username,
      name: me.name,
      avatar: me.avatar,
      time: "Now",
      slides: mine.map(function (src) { return { src: src, caption: "Your story" }; })
    };
  }

  function sequence() {
    var list = [];
    var own = mineStory();
    if (own) list.push(own);
    return list.concat(stories);
  }

  function seenList() {
    return Social.readStore("social_seen_stories", []);
  }

  function markSeen(id) {
    var list = seenList();
    if (list.indexOf(id) === -1) {
      list.push(id);
      Social.writeStore("social_seen_stories", list);
    }
    document.querySelectorAll('.story[data-story="' + id + '"]').forEach(function (node) {
      node.classList.add("is-seen");
    });
  }

  function clearTimer() {
    if (state.timer) clearTimeout(state.timer);
    state.timer = null;
  }

  function startTimer() {
    clearTimer();
    if (state.paused) return;
    state.timer = setTimeout(next, DURATION);
  }

  function show() {
    var story = state.items[state.index];
    var viewer = $("#storyViewer");
    if (!story || !viewer) return;
    var slide = story.slides[state.slide];
    $("#viewerAvatar").src = story.avatar;
    $("#viewerName").textContent = story.username;
    $("#viewerTime").textContent = story.time || "";
    $("#viewerCaption").textContent = slide.caption || "";
    var bars = $("#viewerProgress");
    bars.innerHTML = "";
    story.slides.forEach(function (_, index) {
      var span = document.createElement("span");
      var bar = document.createElement("i");
      if (index < state.slide) span.classList.add("is-done");
      if (index === state.slide) {
        span.classList.add("is-run");
        bar.style.animationDuration = DURATION + "ms";
      }
      span.appendChild(bar);
      bars.appendChild(span);
    });
    var image = $("#viewerImage");
    var skeleton = $("#viewerSkeleton");
    skeleton.hidden = false;
    image.onload = function () {
      skeleton.hidden = true;
      startTimer();
    };
    image.src = slide.src;
    if (image.complete && image.naturalWidth) image.onload();
    if (story.id !== "me") markSeen(story.id);
    viewer.hidden = false;
    Social.lockScroll();
  }

  function openAt(index) {
    state.items = sequence();
    if (!state.items.length) return;
    state.index = Math.max(0, Math.min(index, state.items.length - 1));
    state.slide = 0;
    state.paused = false;
    show();
  }

  function closeViewer() {
    clearTimer();
    var viewer = $("#storyViewer");
    if (viewer) viewer.hidden = true;
    Social.unlockScroll();
  }

  function next() {
    var story = state.items[state.index];
    if (!story) return;
    if (state.slide < story.slides.length - 1) {
      state.slide += 1;
      show();
      return;
    }
    if (state.index < state.items.length - 1) {
      state.index += 1;
      state.slide = 0;
      show();
      return;
    }
    closeViewer();
  }

  function prev() {
    if (state.slide > 0) {
      state.slide -= 1;
      show();
      return;
    }
    if (state.index > 0) {
      state.index -= 1;
      state.slide = Math.max(0, state.items[state.index].slides.length - 1);
      show();
    }
  }

  function pause(on) {
    state.paused = on;
    var current = $("#viewerProgress .is-run i");
    if (current) current.style.animationPlayState = on ? "paused" : "running";
    if (on) clearTimer();
    else startTimer();
  }

  function inject() {
    var wrap = document.createElement("div");
    wrap.innerHTML = [
      '<div class="story-viewer" id="storyViewer" hidden>',
      '<button type="button" class="viewer-nav prev" id="storyPrev" aria-label="Previous"><i class="bi bi-chevron-left"></i></button>',
      '<div class="viewer-card" id="viewerCard">',
      '<div class="viewer-skeleton" id="viewerSkeleton"></div>',
      '<div class="viewer-progress" id="viewerProgress"></div>',
      '<div class="viewer-top"><img class="avatar-sm" id="viewerAvatar" alt=""><div class="grow"><strong id="viewerName"></strong><em id="viewerTime"></em></div>',
      '<button type="button" class="icon-button" id="storyClose" aria-label="Close"><i class="bi bi-x-lg"></i></button></div>',
      '<button type="button" class="tap-zone" id="storyTapPrev" aria-label="Previous story"></button>',
      '<button type="button" class="tap-zone right" id="storyTapNext" aria-label="Next story"></button>',
      '<img id="viewerImage" alt="">',
      '<p class="viewer-caption" id="viewerCaption"></p>',
      '</div>',
      '<button type="button" class="viewer-nav next" id="storyNext" aria-label="Next"><i class="bi bi-chevron-right"></i></button>',
      '</div>'
    ].join("");
    document.body.appendChild(wrap.firstChild);
  }

  onReady(function () {
    var data = document.getElementById("storiesData");
    if (!data || !window.Social) return;
    try { stories = JSON.parse(data.textContent); } catch (err) { stories = []; }
    mine = (window.SOCIAL_BOOT && window.SOCIAL_BOOT.myStories) ? window.SOCIAL_BOOT.myStories.slice() : Social.readStore("social_my_stories", []);
    inject();
    var seen = seenList();
    document.querySelectorAll(".story[data-story]").forEach(function (node) {
      if (seen.indexOf(node.dataset.story) !== -1) node.classList.add("is-seen");
      node.addEventListener("click", function () {
        var list = sequence();
        var offset = mineStory() ? 1 : 0;
        var index = offset + Number(node.dataset.index || 0);
        if (list[index]) openAt(index);
      });
    });
    var yours = document.getElementById("yourStory");
    var adder = document.getElementById("addStory");
    var file = document.getElementById("storyFile");
    if (mine.length && yours) yours.classList.add("has-story");
    if (yours) {
      yours.addEventListener("click", function () {
        var own = mineStory();
        if (!own) {
          if (file) file.click();
          return;
        }
        openAt(0);
      });
    }
    if (adder && file) {
      adder.addEventListener("click", function (event) {
        event.stopPropagation();
        file.click();
      });
      file.addEventListener("change", function () {
        var chosen = file.files && file.files[0];
        file.value = "";
        if (!chosen || chosen.type.indexOf("image") !== 0) {
          Social.toast("Choose a photo for your story");
          return;
        }
        if (window.SOCIAL_BOOT && window.SOCIAL_BOOT.api && window.Social && Social.api) {
          Social.api("story", { file: chosen }, function (res) {
            if (!res.ok) {
              Social.toast(res.error || "Could not add your story");
              return;
            }
            mine.unshift(res.src);
            mine = mine.slice(0, 5);
            window.SOCIAL_BOOT.myStories = mine;
            if (yours) yours.classList.add("has-story");
            Social.toast("Added to your story");
            openAt(0);
          });
          return;
        }
        var reader = new FileReader();
        reader.onload = function () {
          mine = Social.readStore("social_my_stories", []);
          mine.unshift(String(reader.result || ""));
          mine = mine.slice(0, 5);
          if (!Social.writeStore("social_my_stories", mine)) {
            Social.toast("That photo is too large for this demo");
            mine = Social.readStore("social_my_stories", []);
            return;
          }
          if (yours) yours.classList.add("has-story");
          Social.toast("Added to your story");
          openAt(0);
        };
        reader.readAsDataURL(chosen);
      });
    }
    $("#storyClose").addEventListener("click", closeViewer);
    $("#storyNext").addEventListener("click", next);
    $("#storyPrev").addEventListener("click", prev);
    $("#storyTapNext").addEventListener("click", next);
    $("#storyTapPrev").addEventListener("click", prev);
    var card = $("#viewerCard");
    card.addEventListener("pointerdown", function (event) {
      if (event.target.closest("button")) return;
      pause(true);
    });
    card.addEventListener("pointerup", function () { if (state.paused) pause(false); });
    card.addEventListener("pointerleave", function () { if (state.paused) pause(false); });
    $("#storyViewer").addEventListener("click", function (event) {
      if (event.target.id === "storyViewer") closeViewer();
    });
    document.addEventListener("keydown", function (event) {
      var viewer = $("#storyViewer");
      if (!viewer || viewer.hidden) return;
      if (event.key === "Escape") closeViewer();
      if (event.key === "ArrowRight") next();
      if (event.key === "ArrowLeft") prev();
    });
  });
})();
