(function () {
  function onReady(fn) {
    if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", fn);
    else fn();
  }

  function captionNodes(text) {
    var frag = document.createDocumentFragment();
    String(text || "").split(/(\s+)/).forEach(function (part) {
      if (/^#\w+/.test(part)) {
        var link = document.createElement("a");
        link.className = "hash";
        link.href = "explore.php?q=" + encodeURIComponent(part.slice(1));
        link.textContent = part;
        frag.appendChild(link);
      } else {
        frag.appendChild(document.createTextNode(part));
      }
    });
    return frag;
  }

  function renderPost(post) {
    var article = document.createElement("article");
    article.className = "post";
    article.id = "post-" + post.id;
    article.dataset.id = post.id;
    article.dataset.user = post.user || "";
    article.dataset.avatar = post.avatar || "";
    article.dataset.caption = post.caption || "";
    article.dataset.type = post.type || "image";
    if (post.owner) article.dataset.owner = "1";
    if (post.type === "video") article.dataset.video = post.src || "";

    var head = document.createElement("header");
    head.className = "post-head";
    var user = document.createElement("a");
    user.className = "post-user";
    user.href = "profile.php?u=" + encodeURIComponent(post.user || "");
    var avatar = document.createElement("img");
    avatar.className = "avatar";
    avatar.src = post.avatar || "assets/images/avatar-alex.jpg";
    avatar.alt = "";
    var text = document.createElement("span");
    text.className = "post-user-text";
    var name = document.createElement("strong");
    name.className = "username";
    name.textContent = post.user || "";
    text.appendChild(name);
    if (post.location) {
      var place = document.createElement("span");
      place.className = "location";
      place.textContent = post.location;
      text.appendChild(place);
    }
    user.appendChild(avatar);
    user.appendChild(text);

    var more = document.createElement("button");
    more.type = "button";
    more.className = "menu-btn js-more";
    more.setAttribute("aria-label", "More");
    more.innerHTML = '<i class="bi bi-three-dots"></i>';
    head.appendChild(user);
    head.appendChild(more);

    var media = document.createElement("div");
    media.className = "post-media";
    media.dataset.slide = "0";
    var slides = post.slides && post.slides.length ? post.slides : [{ type: post.type || "image", src: post.src || "" }];
    if (slides.length > 1) media.classList.add("has-carousel");
    article.dataset.slides = JSON.stringify(slides);
    slides.forEach(function (slide, index) {
      var pane = document.createElement("div");
      pane.className = "carousel-slide";
      pane.hidden = index !== 0;
      if (slide.type === "video") {
        var video = document.createElement("video");
        video.src = slide.src;
        video.playsInline = true;
        video.loop = true;
        video.muted = true;
        video.setAttribute("preload", "metadata");
        pane.appendChild(video);
        var play = document.createElement("button");
        play.type = "button";
        play.className = "media-btn play-toggle";
        play.setAttribute("aria-label", "Play video");
        play.innerHTML = '<i class="bi bi-play-fill"></i>';
        var sound = document.createElement("button");
        sound.type = "button";
        sound.className = "media-btn sound-toggle";
        sound.setAttribute("aria-label", "Unmute");
        sound.innerHTML = '<i class="bi bi-volume-mute-fill"></i>';
        pane.appendChild(play);
        pane.appendChild(sound);
      } else {
        var img = document.createElement("img");
        img.src = slide.src;
        img.alt = post.caption || "Post image";
        pane.appendChild(img);
      }
      media.appendChild(pane);
    });
    if (slides.length > 1) {
      ["prev", "next"].forEach(function (dir) {
        var button = document.createElement("button");
        button.type = "button";
        button.className = "carousel-btn " + dir;
        button.setAttribute("aria-label", dir === "prev" ? "Previous" : "Next");
        button.innerHTML = '<i class="bi bi-chevron-' + (dir === "prev" ? "left" : "right") + '"></i>';
        if (dir === "prev") button.hidden = true;
        media.appendChild(button);
      });
      var dots = document.createElement("div");
      dots.className = "carousel-dots";
      slides.forEach(function (_, index) {
        var dot = document.createElement("button");
        dot.type = "button";
        dot.className = "carousel-dot" + (index === 0 ? " is-on" : "");
        dot.setAttribute("aria-label", "Item " + (index + 1));
        dots.appendChild(dot);
      });
      media.appendChild(dots);
    }

    var actions = document.createElement("div");
    actions.className = "post-actions";
    var left = document.createElement("div");
    left.className = "post-actions-left";
    left.innerHTML = '<button type="button" class="action-btn like-btn" aria-label="Like" aria-pressed="false"><i class="bi bi-heart"></i></button><button type="button" class="action-btn js-comment" aria-label="Comment"><i class="bi bi-chat"></i></button><button type="button" class="action-btn js-share" aria-label="Share"><i class="bi bi-send"></i></button>';
    var save = document.createElement("button");
    save.type = "button";
    save.className = "action-btn save-btn";
    save.setAttribute("aria-label", "Save");
    save.setAttribute("aria-pressed", "false");
    save.innerHTML = '<i class="bi bi-bookmark"></i>';
    actions.appendChild(left);
    actions.appendChild(save);

    var body = document.createElement("div");
    body.className = "post-body";
    var likes = document.createElement("button");
    likes.type = "button";
    likes.className = "like-count";
    var count = document.createElement("span");
    count.className = "js-like-count";
    count.dataset.base = "0";
    count.textContent = "0";
    likes.appendChild(count);
    likes.appendChild(document.createTextNode(" likes"));
    var caption = document.createElement("p");
    caption.className = "caption";
    var profile = document.createElement("a");
    profile.href = user.href;
    var strong = document.createElement("strong");
    strong.textContent = post.user || "";
    profile.appendChild(strong);
    caption.appendChild(profile);
    caption.appendChild(document.createTextNode(" "));
    var cap = document.createElement("span");
    cap.className = "caption-text";
    cap.appendChild(captionNodes(post.caption || ""));
    caption.appendChild(cap);
    var time = document.createElement("time");
    time.className = "post-time";
    time.dateTime = new Date().toISOString();
    time.textContent = post.time || "Just now";
    body.appendChild(likes);
    body.appendChild(caption);
    body.appendChild(time);

    article.appendChild(head);
    article.appendChild(media);
    article.appendChild(actions);
    article.appendChild(body);
    return article;
  }

  function bindClicks(media) {
    if (!media || media.dataset.clicks) return;
    media.dataset.clicks = "1";
    var pending = null;
    media.addEventListener("click", function (event) {
      if (event.target.closest("button")) return;
      if (pending) {
        clearTimeout(pending);
        pending = null;
        return;
      }
      pending = setTimeout(function () {
        pending = null;
        var video = media.querySelector(".carousel-slide:not([hidden]) video") || media.querySelector("video");
        if (!video) return;
        if (video.paused) {
          var play = video.play();
          if (play && play.catch) play.catch(function () {});
        } else {
          video.pause();
        }
      }, 220);
    });
    media.addEventListener("dblclick", function (event) {
      if (event.target.closest("button")) return;
      var root = media.closest("[data-id]");
      if (!root || !window.Social) return;
      if (Social.toggleLike(root, true)) {
        var heart = document.createElement("i");
        heart.className = "bi bi-heart-fill burst-heart";
        media.appendChild(heart);
        setTimeout(function () { heart.remove(); }, 700);
      }
    });
  }

  window.SocialFeed = {
    prepend: function (post) {
      var feed = document.getElementById("feed");
      if (!feed || !post) return;
      var article = renderPost(post);
      feed.prepend(article);
      bindClicks(article.querySelector(".post-media"));
      if (window.Social) {
        Social.paint(article);
        Social.bindMedia(article);
        var image = article.querySelector("img");
        if (image) Social.markLoaded(image);
      }
    }
  };

  onReady(function () {
    var feed = document.getElementById("feed");
    if (!feed || !window.Social) return;
    if (!(window.SOCIAL_BOOT && window.SOCIAL_BOOT.api)) {
      Social.readStore("social_posts", []).slice().reverse().forEach(function (post) {
        if (post && post.src) SocialFeed.prepend(post);
      });
    }
    feed.querySelectorAll(".post-media").forEach(bindClicks);
    if (Social.applyControl) Social.applyControl();
  });
})();
