(function () {
  "use strict";

  var isStatic = new URLSearchParams(window.location.search).get("static") === "1";

  /* -------------------------------------------------
   * 1. Header, Dropdown, Mobile Drawer & Sticky Bar
   * ------------------------------------------------- */
  function initHeader() {
    var pageWrapper = document.getElementById("pageWrapper");
    var origNav = document.querySelector("header nav.original");
    var stickyNav = document.querySelector("header nav.sticky-header");
    if (!origNav) return;

    var origHolder = origNav.querySelector(".navigation-holder");
    var openBtns = document.querySelectorAll("header .open-btn");
    var closeBtn = origHolder ? origHolder.querySelector(".close-navbar") : null;
    var navLists = document.querySelectorAll("header ul.navbar-nav");
    var mobileContactLink = origHolder ? origHolder.querySelector(".mobile-contact-item a") : null;

    var openDesktopKey = null;
    var openedByHover = false;
    var lastPointerType = "mouse";
    var mobileMenuOpen = false;
    var mobileProductsOpen = false;
    var stickyOn = false;

    function isSmallScreen() {
      return window.innerWidth <= 991;
    }

    function setNavTabIndexes(navEl, hidden) {
      if (!navEl) return;
      navEl.setAttribute("aria-hidden", hidden ? "true" : "false");
      var focusables = navEl.querySelectorAll(".open-btn, .navbar-brand, .navbar-nav > li:not(.mobile-contact-item) > a, .search-contact a");
      focusables.forEach(function (el) {
        if (hidden) {
          el.setAttribute("tabindex", "-1");
        } else {
          el.removeAttribute("tabindex");
        }
      });
    }

    function setDesktopDropdown(navKey, viaHover) {
      openDesktopKey = navKey;
      openedByHover = viaHover;

      document.querySelectorAll("header li.menu-item-has-children").forEach(function (li) {
        var key = li.getAttribute("data-nav-key");
        var isOpen = !isSmallScreen() && navKey !== null && key === navKey;
        li.classList.toggle("dropdown-open", isOpen);

        var trigger = li.querySelector(":scope > a");
        var subMenu = li.querySelector(":scope > .sub-menu");
        if (trigger && !isSmallScreen()) {
          trigger.setAttribute("aria-expanded", isOpen ? "true" : "false");
        }
        if (subMenu && !isSmallScreen()) {
          if (isOpen) {
            var rect = li.getBoundingClientRect();
            subMenu.classList.toggle("align-right", rect.left + 300 > window.innerWidth - 10);
          }
          subMenu.setAttribute("aria-hidden", isOpen ? "false" : "true");
          subMenu.querySelectorAll("a").forEach(function (a) {
            a.setAttribute("tabindex", isOpen ? "0" : "-1");
          });
        }
      });
    }

    function syncMobileState() {
      var small = isSmallScreen();
      navLists.forEach(function (ul) {
        ul.classList.toggle("small-nav", small);
      });

      if (!small) {
        mobileMenuOpen = false;
        mobileProductsOpen = false;
      }

      if (pageWrapper) {
        pageWrapper.classList.toggle("body-overlay", small && mobileMenuOpen);
      }
      if (origHolder) {
        origHolder.classList.toggle("slideInn", small && mobileMenuOpen);
      }
      openBtns.forEach(function (btn) {
        btn.setAttribute("aria-expanded", small && mobileMenuOpen ? "true" : "false");
      });
      if (closeBtn) {
        closeBtn.setAttribute("tabindex", small && mobileMenuOpen ? "0" : "-1");
      }
      if (mobileContactLink) {
        mobileContactLink.setAttribute("tabindex", small && mobileMenuOpen ? "0" : "-1");
      }

      if (origHolder) {
        var mobLi = origHolder.querySelector("li.menu-item-has-children");
        if (mobLi) {
          mobLi.classList.toggle("accordion-open", small && mobileProductsOpen);
          var trig = mobLi.querySelector(":scope > a");
          var sub = mobLi.querySelector(":scope > .sub-menu");
          if (small) {
            if (trig) trig.setAttribute("aria-expanded", mobileProductsOpen ? "true" : "false");
            var accessible = mobileMenuOpen && mobileProductsOpen;
            if (sub) {
              sub.setAttribute("aria-hidden", accessible ? "false" : "true");
              sub.querySelectorAll("a").forEach(function (a) {
                a.setAttribute("tabindex", accessible ? "0" : "-1");
              });
            }
          } else {
            mobLi.classList.remove("accordion-open");
          }
        }
      }
    }

    openBtns.forEach(function (btn) {
      btn.addEventListener("click", function () {
        mobileMenuOpen = !mobileMenuOpen;
        syncMobileState();
      });
    });

    if (closeBtn) {
      closeBtn.addEventListener("click", function () {
        mobileMenuOpen = false;
        syncMobileState();
      });
    }

    document.querySelectorAll("header li.menu-item-has-children").forEach(function (li) {
      var navKey = li.getAttribute("data-nav-key");
      var trigger = li.querySelector(":scope > a");
      var subLinks = li.querySelectorAll(".sub-menu a");

      li.addEventListener("mouseenter", function () {
        var hiddenSticky = navKey === "sticky" && !stickyOn;
        if (!isSmallScreen() && !hiddenSticky) {
          setDesktopDropdown(navKey, true);
        }
      });

      li.addEventListener("mouseleave", function () {
        if (!isSmallScreen() && openDesktopKey === navKey) {
          setDesktopDropdown(null, false);
        }
      });

      li.addEventListener("focusout", function (e) {
        if (!isSmallScreen() && !li.contains(e.relatedTarget)) {
          if (openDesktopKey === navKey) {
            setDesktopDropdown(null, false);
          }
        }
      });

      if (trigger) {
        trigger.addEventListener("pointerdown", function (e) {
          lastPointerType = e.pointerType || "mouse";
        });

        trigger.addEventListener("keydown", function (e) {
          if (isSmallScreen()) return;
          if (e.key === "ArrowDown" || e.key === " ") {
            e.preventDefault();
            setDesktopDropdown(navKey, false);
          } else if (e.key === "Escape" && openDesktopKey === navKey) {
            e.preventDefault();
            setDesktopDropdown(null, false);
          }
        });

        trigger.addEventListener("click", function (e) {
          if (isSmallScreen()) {
            e.preventDefault();
            mobileProductsOpen = !mobileProductsOpen;
            syncMobileState();
            return;
          }
          var isTouchTap = lastPointerType === "touch";
          var currentlyOpen = openDesktopKey === navKey;
          if (!currentlyOpen || (isTouchTap && openedByHover)) {
            e.preventDefault();
            setDesktopDropdown(navKey, false);
          } else {
            setDesktopDropdown(null, false);
          }
        });
      }

      subLinks.forEach(function (a) {
        a.addEventListener("click", function () {
          setDesktopDropdown(null, false);
          mobileMenuOpen = false;
          syncMobileState();
        });
      });
    });

    document.addEventListener("mousedown", function (e) {
      if (openDesktopKey) {
        var activeLi = document.querySelector('header li.menu-item-has-children[data-nav-key="' + openDesktopKey + '"]');
        if (activeLi && !activeLi.contains(e.target)) {
          setDesktopDropdown(null, false);
        }
      }
      if (mobileMenuOpen && origHolder) {
        if (!e.target.closest("header nav.original .navigation-holder") && !e.target.closest("header .open-btn")) {
          mobileMenuOpen = false;
          syncMobileState();
        }
      }
    });

    document.addEventListener("touchstart", function (e) {
      if (openDesktopKey) {
        var activeLi = document.querySelector('header li.menu-item-has-children[data-nav-key="' + openDesktopKey + '"]');
        if (activeLi && !activeLi.contains(e.target)) {
          setDesktopDropdown(null, false);
        }
      }
      if (mobileMenuOpen && origHolder) {
        if (!e.target.closest("header nav.original .navigation-holder") && !e.target.closest("header .open-btn")) {
          mobileMenuOpen = false;
          syncMobileState();
        }
      }
    }, { passive: true });

    document.addEventListener("keydown", function (e) {
      if (e.key === "Escape") {
        if (openDesktopKey) {
          var trig = document.querySelector('header li.menu-item-has-children[data-nav-key="' + openDesktopKey + '"] > a');
          setDesktopDropdown(null, false);
          if (trig) trig.focus();
        }
        if (mobileMenuOpen) {
          mobileMenuOpen = false;
          syncMobileState();
        }
      }
    });

    var lastScrollTop = window.scrollY;
    window.addEventListener("scroll", function () {
      var st = window.scrollY;
      if (st > 1000) {
        stickyOn = st <= lastScrollTop;
      } else {
        stickyOn = false;
      }
      lastScrollTop = st;
      if (stickyNav) {
        stickyNav.classList.toggle("sticky-on", stickyOn);
        setNavTabIndexes(stickyNav, !stickyOn);
      }
      if (!stickyOn && openDesktopKey === "sticky") {
        setDesktopDropdown(null, false);
      }
    }, { passive: true });

    window.addEventListener("resize", function () {
      if (isSmallScreen()) {
        setDesktopDropdown(null, false);
      } else {
        mobileMenuOpen = false;
        mobileProductsOpen = false;
      }
      syncMobileState();
    });

    syncMobileState();
    setNavTabIndexes(stickyNav, true);
  }

  /* -------------------------------------------------
   * 3. Hero Category Showcase Dock
   * ------------------------------------------------- */
  function initHeroSlider() {
    var frame = document.getElementById("sgHeroFrame");
    var wordEl = document.getElementById("sgHeroWord");
    var badgeEl = document.getElementById("sgHeroBadge");
    var badgeTextEl = document.getElementById("sgHeroBadgeText");
    var dockItems = document.querySelectorAll(".sg-dock-item[data-hero-cat]");
    if (!frame || !dockItems.length) return;

    var currentIndex = 0;
    var paused = false;

    function selectDockItem(btn, animateWord) {
      var img = btn.getAttribute("data-image");
      var word = btn.getAttribute("data-word");
      var badge = btn.getAttribute("data-badge");
      var href = btn.getAttribute("data-href");

      if (img) frame.style.backgroundImage = 'url("' + img + '")';
      if (wordEl && word) {
        wordEl.textContent = word;
        if (animateWord) {
          wordEl.classList.remove("sg-hero-word-anim");
          void wordEl.offsetWidth;
          wordEl.classList.add("sg-hero-word-anim");
        }
      }
      if (badgeTextEl && badge) badgeTextEl.textContent = badge;
      if (badgeEl && href) badgeEl.setAttribute("href", href);

      dockItems.forEach(function (item, idx) {
        var active = item === btn;
        if (active) currentIndex = idx;
        item.classList.toggle("is-active", active);
        item.setAttribute("aria-selected", active ? "true" : "false");
        var goLink = item.querySelector(".sg-dock-go");
        if (goLink) goLink.setAttribute("tabindex", active ? "0" : "-1");
      });
    }

    dockItems.forEach(function (btn) {
      btn.addEventListener("click", function () {
        selectDockItem(btn, true);
      });
    });

    if (!isStatic && dockItems.length > 1) {
      frame.addEventListener("mouseenter", function () { paused = true; });
      frame.addEventListener("mouseleave", function () { paused = false; });
      frame.addEventListener("focusin", function () { paused = true; });
      frame.addEventListener("focusout", function () { paused = false; });

      window.setInterval(function () {
        if (!paused) {
          var next = (currentIndex + 1) % dockItems.length;
          selectDockItem(dockItems[next], true);
        }
      }, 6000);
    }
  }

  /* -------------------------------------------------
   * 4. Product Range Interactive Panel (Home)
   * ------------------------------------------------- */
  function initProductRangeSlider() {
    var triggers = document.querySelectorAll(".sg-panel-trigger[data-panel-index]");
    var panelImg = document.getElementById("sgPanelImg");
    var panelTitle = document.getElementById("sgPanelTitle");
    var panelDesc = document.getElementById("sgPanelDesc");
    var panelLink = document.getElementById("sgPanelLink");
    var panelCard = document.querySelector(".sg-panel-right .sg-panel-card");
    if (!triggers.length) return;

    triggers.forEach(function (btn) {
      btn.addEventListener("click", function () {
        var title = btn.getAttribute("data-panel-title");
        var desc = btn.getAttribute("data-panel-desc");
        var img = btn.getAttribute("data-panel-img");
        var href = btn.getAttribute("data-panel-href");

        if (panelImg && img) {
          panelImg.setAttribute("src", img);
          if (title) panelImg.setAttribute("alt", title);
        }
        if (panelTitle && title) panelTitle.textContent = title;
        if (panelDesc && desc) panelDesc.textContent = desc;
        if (panelLink && href) panelLink.setAttribute("href", href);

        if (panelCard) {
          panelCard.classList.remove("sg-panel-anim");
          void panelCard.offsetWidth;
          panelCard.classList.add("sg-panel-anim");
        }

        triggers.forEach(function (other) {
          var active = other === btn;
          other.setAttribute("aria-selected", active ? "true" : "false");
          var li = other.closest(".sg-panel-item");
          if (li) li.classList.toggle("is-active", active);
        });
      });
    });
  }

  /* -------------------------------------------------
   * 5. Product Detail Gallery Slider
   * ------------------------------------------------- */
  function initProductGallerySlider() {
    var slider = document.querySelector(".post-slider");
    if (!slider) return;

    var outer = slider.querySelector(".owl-stage-outer");
    var stage = slider.querySelector(".owl-stage");
    var items = slider.querySelectorAll(".owl-item");
    var prevBtn = slider.querySelector(".owl-prev");
    var nextBtn = slider.querySelector(".owl-next");
    var index = 0;
    var margin = 30;

    function layout() {
      var stageW = outer ? outer.clientWidth : 750;
      var step = stageW + margin;
      if (stage) {
        stage.style.width = (items.length * step) + "px";
        stage.style.transform = "translate3d(-" + (index * step) + "px, 0px, 0px)";
      }
      items.forEach(function (item, i) {
        item.style.width = stageW + "px";
        item.style.marginRight = margin + "px";
        item.classList.toggle("active", i === index);
      });
    }

    if (prevBtn) {
      prevBtn.addEventListener("click", function () {
        index = (index - 1 + items.length) % items.length;
        layout();
      });
    }
    if (nextBtn) {
      nextBtn.addEventListener("click", function () {
        index = (index + 1) % items.length;
        layout();
      });
    }

    if (outer && typeof ResizeObserver !== "undefined") {
      new ResizeObserver(layout).observe(outer);
    }
    window.addEventListener("resize", layout);
    layout();
  }

  /* -------------------------------------------------
   * 6. Odometer Counters
   * ------------------------------------------------- */
  function initOdometers() {
    var odos = document.querySelectorAll(".odometer[data-count]");
    if (!odos.length) return;

    function renderDigits(el, val) {
      var digits = String(val).split("");
      var html = '<span class="odometer-inside">';
      digits.forEach(function (d) {
        html += '<span class="odometer-digit"><span class="odometer-digit-spacer">8</span><span class="odometer-digit-inner"><span class="odometer-ribbon"><span class="odometer-ribbon-inner"><span class="odometer-value">' + d + '</span></span></span></span></span>';
      });
      html += "</span>";
      el.innerHTML = html;
    }

    odos.forEach(function (el) {
      var target = parseInt(el.getAttribute("data-count") || "0", 10);
      if (isStatic) {
        renderDigits(el, target);
        return;
      }

      var started = false;
      function animate() {
        if (started) return;
        started = true;
        var duration = 900;
        var start = performance.now();
        function tick(now) {
          var t = Math.min(1, (now - start) / duration);
          var eased = 1 - Math.pow(1 - t, 3);
          renderDigits(el, Math.round(eased * target));
          if (t < 1) requestAnimationFrame(tick);
        }
        requestAnimationFrame(tick);
      }

      if (typeof IntersectionObserver !== "undefined") {
        var obs = new IntersectionObserver(function (entries) {
          if (entries.some(function (e) { return e.isIntersecting; })) {
            animate();
            obs.disconnect();
          }
        }, { threshold: 0.15 });
        obs.observe(el);
      } else {
        animate();
      }
    });
  }

  /* -------------------------------------------------
   * 7. Lightbox Modal & Back-to-Top
   * ------------------------------------------------- */
  function initLightboxAndScrollTop() {
    var modal = document.getElementById("lightboxModal");
    var modalImg = document.getElementById("lightboxImg");
    var closeBtn = document.getElementById("lightboxClose");

    document.querySelectorAll("a[data-lightbox]").forEach(function (link) {
      link.addEventListener("click", function (e) {
        e.preventDefault();
        var src = link.getAttribute("href");
        if (modal && modalImg && src) {
          modalImg.setAttribute("src", src);
          modal.hidden = false;
        }
      });
    });

    function closeModal() {
      if (modal) {
        modal.hidden = true;
        if (modalImg) modalImg.setAttribute("src", "");
      }
    }

    if (closeBtn) closeBtn.addEventListener("click", closeModal);
    if (modal) {
      modal.addEventListener("click", function (e) {
        if (e.target === modal) closeModal();
      });
    }
    document.addEventListener("keydown", function (e) {
      if (e.key === "Escape" && modal && !modal.hidden) closeModal();
    });

    document.querySelectorAll(".back-to-top").forEach(function (btn) {
      btn.addEventListener("click", function (e) {
        e.preventDefault();
        window.scrollTo({ top: 0, behavior: "smooth" });
      });
    });
  }

  /* -------------------------------------------------
   * 8. Catalogue & Inquiry PHP Form Handlers (AJAX + Fallback)
   * ------------------------------------------------- */
  function initForms() {
    var catForm = document.getElementById("catalogueForm");
    var catFeedback = document.getElementById("catalogueFeedback");
    if (catForm && catFeedback) {
      catForm.addEventListener("submit", function (e) {
        e.preventDefault();
        var emailInput = catForm.querySelector('input[name="email"]');
        var emailVal = emailInput ? emailInput.value.trim() : "";
        if (!emailVal || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(emailVal)) {
          catFeedback.textContent = "Please enter a valid email address.";
          catFeedback.hidden = false;
          return;
        }
        fetch(catForm.getAttribute("action") || "catalogue_submit.php", {
          method: "POST",
          headers: { "Accept": "application/json" },
          body: new FormData(catForm),
        })
          .then(function (r) { return r.json(); })
          .then(function (data) {
            var msg = data.message || "Thank you! Your catalogue request has been noted.";
            if (data.ok && data.downloadUrl) {
              catFeedback.innerHTML = msg + ' <a href="' + data.downloadUrl + '" download class="tpf-feedback-dl">Download PDF</a>';
              if (typeof window.sgmcTrackGA === "function") {
                window.sgmcTrackGA("catalogue_download", { method: "footer_form" });
              }
            } else {
              catFeedback.textContent = msg;
            }
            catFeedback.hidden = false;
            if (data.ok && emailInput) emailInput.value = "";
          })
          .catch(function () {
            catFeedback.textContent = "Thank you! Your catalogue request has been noted.";
            catFeedback.hidden = false;
            if (emailInput) emailInput.value = "";
          });
      });
    }

    var profileModal = document.getElementById("profileDownloadModal");
    var profileClose = document.getElementById("profileDownloadClose");
    var profileForm = document.getElementById("profileDownloadForm");
    var profileFeedback = document.getElementById("profileDownloadFeedback");
    var pendingPdfHref = "assets/docs/shree-gurukrupa-metal-cast-catalogue.pdf";

    if (profileModal) {
      document.addEventListener("click", function (e) {
        var trigger = e.target && e.target.closest ? e.target.closest('[data-profile-download="true"]') : null;
        if (!trigger) return;
        e.preventDefault();
        pendingPdfHref = trigger.getAttribute("href") || pendingPdfHref;
        if (profileFeedback) {
          profileFeedback.hidden = true;
          profileFeedback.textContent = "";
          profileFeedback.className = "form-feedback-msg";
        }
        profileModal.hidden = false;
        var firstInput = profileModal.querySelector("#pd_company");
        if (firstInput) firstInput.focus();
      });

      if (profileClose) {
        profileClose.addEventListener("click", function () {
          profileModal.hidden = true;
        });
      }
      profileModal.addEventListener("click", function (e) {
        if (e.target === profileModal) profileModal.hidden = true;
      });
    }

    if (profileForm && profileFeedback) {
      profileForm.addEventListener("submit", function (e) {
        e.preventDefault();
        var co = ((profileForm.querySelector('[name="company_name"]') || {}).value || "").trim();
        var pe = ((profileForm.querySelector('[name="person_name"]') || {}).value || "").trim();
        var ph = ((profileForm.querySelector('[name="phone"]') || {}).value || "").trim();
        var em = ((profileForm.querySelector('[name="email"]') || {}).value || "").trim();
        var ci = ((profileForm.querySelector('[name="city"]') || {}).value || "").trim();
        var cn = ((profileForm.querySelector('[name="country"]') || {}).value || "").trim();

        var err = null;
        if (!co) err = "Please enter your company name.";
        else if (!pe) err = "Please enter your name.";
        else if (ph.length < 6) err = "Please enter a valid contact number.";
        else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(em)) err = "Please enter a valid email address.";
        else if (!ci) err = "Please enter your city.";
        else if (!cn || cn === "-SELECT-") err = "Please select your country.";

        if (err) {
          profileFeedback.textContent = err;
          profileFeedback.className = "form-feedback-msg error";
          profileFeedback.hidden = false;
          return;
        }

        fetch(profileForm.getAttribute("action") || "catalogue_submit.php", {
          method: "POST",
          headers: { "Accept": "application/json" },
          body: new FormData(profileForm)
        })
          .then(function (r) { return r.json(); })
          .then(function (data) {
            profileFeedback.textContent = data.message || (data.ok ? "Thank you! Starting PDF download..." : "Please check your details.");
            profileFeedback.className = "form-feedback-msg " + (data.ok ? "success" : "error");
            profileFeedback.hidden = false;
            if (data.ok) {
              if (typeof window.sgmcTrackGA === "function") {
                window.sgmcTrackGA("catalogue_download", { method: "profile_modal", country: cn });
              }
              var dl = document.createElement("a");
              dl.href = data.downloadUrl || pendingPdfHref;
              dl.setAttribute("download", "Shree-Gurukrupa-Metal-Cast-Company-Profile.pdf");
              document.body.appendChild(dl);
              dl.click();
              document.body.removeChild(dl);
              profileForm.reset();
              window.setTimeout(function () {
                profileModal.hidden = true;
              }, 1100);
            }
          })
          .catch(function () {
            profileFeedback.textContent = "Could not submit right now. Please try again.";
            profileFeedback.className = "form-feedback-msg error";
            profileFeedback.hidden = false;
          });
      });
    }

    var inqForm = document.getElementById("inquiryForm");
    var inqFeedback = document.getElementById("inquiryFeedback");
    if (inqForm && inqFeedback) {
      inqForm.addEventListener("submit", function (e) {
        e.preventDefault();
        var company = (inqForm.querySelector('[name="company_name"]') || {}).value || "";
        var name = (inqForm.querySelector('[name="your_name"]') || {}).value || "";
        var phone = (inqForm.querySelector('[name="your_phone"]') || {}).value || "";
        var email = (inqForm.querySelector('[name="your_email"]') || {}).value || "";
        var country = (inqForm.querySelector('[name="Country"]') || {}).value || "-SELECT-";
        var website = (inqForm.querySelector('[name="company_website"]') || {}).value || "";
        var category = (inqForm.querySelector('[name="product_category"]') || {}).value || "";
        var qty = (inqForm.querySelector('[name="required_quantity"]') || {}).value || "";
        var unit = (inqForm.querySelector('[name="quantity_unit"]') || {}).value || "";
        var orderValue = (inqForm.querySelector('[name="estimated_order_value"]') || {}).value || "";
        var cardInput = inqForm.querySelector('[name="visiting_card"]');
        var drawInput = inqForm.querySelector('[name="technical_drawing"]');
        var msg = (inqForm.querySelector('[name="your_message"]') || {}).value || "";

        var err = null;
        if (!company.trim()) err = "Please enter your company name.";
        else if (!name.trim()) err = "Please enter your name.";
        else if (!phone.trim() || phone.trim().length < 6) err = "Please enter a valid contact number.";
        else if (!email.trim() || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.trim())) err = "Please enter a valid email address.";
        else if (country === "-SELECT-") err = "Please select your country.";
        else if (!category.trim()) err = "Please select a product category.";
        else if (!qty.trim() || isNaN(Number(qty)) || Number(qty) <= 0) err = "Please enter a valid required quantity.";
        else if (!unit.trim()) err = "Please select a quantity unit.";
        else if (cardInput && cardInput.files && cardInput.files[0]) {
          var cardFile = cardInput.files[0];
          if (!/^image\/(jpeg|png|webp)$/i.test(cardFile.type) && !/\.(jpe?g|png|webp)$/i.test(cardFile.name)) {
            err = "Visiting card must be a JPG, PNG, or WEBP image.";
          } else if (cardFile.size > 5 * 1024 * 1024) {
            err = "Visiting card image must be 5 MB or smaller.";
          }
        }
        if (!err && drawInput && drawInput.files && drawInput.files[0]) {
          var drawFile = drawInput.files[0];
          if (!/\.(pdf|jpe?g|png|webp|dwg|dxf)$/i.test(drawFile.name)) {
            err = "Technical drawing must be PDF, JPG, PNG, WEBP, DWG, or DXF.";
          } else if (drawFile.size > 10 * 1024 * 1024) {
            err = "Technical drawing file must be 10 MB or smaller.";
          }
        }
        if (!err && !msg.trim()) err = "Please enter your inquiry message.";

        if (err) {
          inqFeedback.className = "form-feedback-msg error";
          inqFeedback.textContent = err;
          inqFeedback.hidden = false;
          return;
        }

        var cardName = (cardInput && cardInput.files && cardInput.files[0]) ? cardInput.files[0].name : "";
        var drawName = (drawInput && drawInput.files && drawInput.files[0]) ? drawInput.files[0].name : "";
        var waLines = [
          "*New Product Inquiry - Shree Gurukrupa Metal Cast*",
          "Company Name: " + company.trim(),
          "Person Name: " + name.trim(),
          "Contact Number: " + phone.trim(),
          "Email Address: " + email.trim(),
          "Country: " + country.trim(),
        ];
        if (website.trim()) waLines.push("Company Website: " + website.trim());
        waLines.push("Product Category: " + category.trim());
        waLines.push("Required Quantity: " + qty.trim() + " " + unit.trim());
        if (orderValue.trim()) waLines.push("Estimated Order Value: " + orderValue.trim());
        if (cardName) waLines.push("Visiting Card: " + cardName + " (please attach image in chat)");
        if (drawName) waLines.push("Technical Drawing / Sample: " + drawName + " (please attach file in chat)");
        waLines.push("Message / Specifications: " + msg.trim());

        var waUrl = "https://wa.me/917984859934?text=" + encodeURIComponent(waLines.join("\n"));

        function openWhatsAppInquiry() {
          var win = window.open(waUrl, "_blank", "noopener,noreferrer");
          if (!win) {
            window.location.href = waUrl;
          }
        }

        fetch(inqForm.getAttribute("action") || "contacts.php", {
          method: "POST",
          headers: { "Accept": "application/json" },
          body: new FormData(inqForm),
        })
          .then(function (r) { return r.json(); })
          .then(function (data) {
            inqFeedback.className = "form-feedback-msg " + (data.ok ? "success" : "error");
            inqFeedback.textContent = data.message || "Thank you for your inquiry. Our team will get back to you shortly.";
            inqFeedback.hidden = false;
            if (data.ok) {
              inqForm.reset();
              openWhatsAppInquiry();
            }
          })
          .catch(function () {
            inqFeedback.className = "form-feedback-msg success";
            inqFeedback.textContent = "Thank you for your inquiry. Our team will get back to you shortly.";
            inqFeedback.hidden = false;
            inqForm.reset();
            openWhatsAppInquiry();
          });
      });
    }
  }

  /* -------------------------------------------------
   * 9. Scroll-Triggered Section & Card Reveals
   * ------------------------------------------------- */
  function initScrollReveals() {
    var targets = document.querySelectorAll(
      ".mission-vision-section .grid, .features-section-s3 .grid, .infra-card, .product-catalogue-card, .process-stage-card, .sg-industry-card, .sg-standard-card, .sg-readiness-card, .contact-pg-section .contact-info > div, .story-section .details, .story-section-s2 .right-col"
    );
    if (!targets.length) return;

    if (isStatic || typeof IntersectionObserver === "undefined") {
      return;
    }

    targets.forEach(function (el, idx) {
      el.classList.add("sg-reveal");
      el.style.setProperty("--sg-delay", ((idx % 4) * 55) + "ms");
    });

    var obs = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting) {
          entry.target.classList.add("is-revealed");
          obs.unobserve(entry.target);
        }
      });
    }, { threshold: 0.08, rootMargin: "0px 0px -30px 0px" });

    targets.forEach(function (el) { obs.observe(el); });
  }

  /* -------------------------------------------------
   * 10. Pushpin Tear Footer (3-Stage Opening, Pointer Lift, Re-Pin Morph)
   * ------------------------------------------------- */
  function initTearFooter() {
    var root = document.getElementById("sgTearFooter");
    var svg = document.getElementById("tpfStage");
    var sheetPath = document.getElementById("tpfSheetPath");
    var rimPath = document.getElementById("tpfRimPath");
    var pinBtn = document.getElementById("tpfPin");
    var copyBtn = document.getElementById("tpfCopyEmail");
    var toast = document.getElementById("tpfToast");
    var clockEl = document.getElementById("tpfClock");
    if (!root || !svg || !sheetPath || !rimPath) return;

    var RIDGE_N = 84;
    var START = 1.06;
    var FLAPS = 6;
    var seed = 7;
    var reduced = typeof matchMedia !== "undefined" && matchMedia("(prefers-reduced-motion: reduce)").matches;

    function clamp01(v) { return !isFinite(v) ? 0 : (v < 0 ? 0 : v > 1 ? 1 : v); }

    function rng(s) {
      var a = (Math.floor(s) >>> 0);
      return function () {
        a = (a + 0x6d2b79f5) >>> 0;
        var t = a;
        t = Math.imul(t ^ (t >>> 15), t | 1);
        t ^= t + Math.imul(t ^ (t >>> 7), t | 61);
        return ((t ^ (t >>> 14)) >>> 0) / 4294967296;
      };
    }

    var XS = (function () {
      var r = rng(911);
      var out = [];
      for (var i = 0; i < RIDGE_N; i++) {
        var u = i / (RIDGE_N - 1);
        var j = i > 0 && i < RIDGE_N - 1 ? (r() - 0.5) * (0.8 / RIDGE_N) : 0;
        out.push(-0.02 + u * 1.04 + j);
      }
      return out;
    })();

    function ridgeFloor(x, compact) {
      var d = Math.abs(x - 0.5);
      if (compact) {
        if (d < 0.13) return 0.51;
        if (d < 0.25) return 0.54;
        return 0.59;
      }
      if (d < 0.13) return 0.39;
      if (d < 0.25) return 0.43;
      return 0.5;
    }

    function makeTear(s) {
      var compact = window.innerWidth <= 991;
      var r = rng(s);
      var ph = [r() * 6.283, r() * 6.283, r() * 6.283];
      var ys = [], rim = [], lag = [];
      for (var i = 0; i < RIDGE_N; i++) {
        var x = XS[i];
        var d = Math.min(1, Math.abs(x - 0.5) * 2);
        var base = compact
          ? 0.53 + 0.24 * Math.pow(d, 1.35)
          : 0.43 + 0.3 * Math.pow(d, 1.35);
        var wander = (0.022 * Math.sin(x * 7 + ph[0]) + 0.016 * Math.sin(x * 13 + ph[1]) + 0.01 * Math.sin(x * 29 + ph[2])) * (0.45 + 0.55 * d);
        var spike = r() < 0.16 ? 2.3 : 1;
        var jag = (r() - 0.5) * 0.022 * spike;
        ys.push(Math.min(0.82, Math.max(ridgeFloor(x, compact), base + wander + jag)));
        rim.push(1.4 + r() * 3.6);
        lag.push(Math.min(0.48, d * 0.4 + 0.04 + 0.03 * Math.sin(x * 23 + ph[1]) + r() * 0.012));
      }
      var slots = [0.05, 0.19, 0.33, 0.67, 0.81, 0.95];
      var up = r() < 0.5 ? [2, 4] : [1, 3];
      var flaps = slots.map(function (slot, k) {
        var x = slot + (r() - 0.5) * 0.05;
        var span = 3 + Math.floor(r() * 5);
        var at = Math.max(0, Math.min(RIDGE_N - 1 - span, Math.round(x * (RIDGE_N - 1))));
        var dir = up.indexOf(k) !== -1 ? -1 : 1;
        var outer = k === 0 || k === slots.length - 1;
        var len = dir < 0 ? 0.022 + r() * 0.022 : outer ? 0.085 + r() * 0.04 : 0.045 + r() * 0.05;
        return { at: at, span: span, len: len, skew: (r() - 0.5) * 1.1, dir: dir, jag: [r() - 0.5, r() - 0.5, r() - 0.5, r() - 0.5] };
      });
      return { ys: ys, rim: rim, lag: lag, flaps: flaps };
    }

    function easeTear(t) {
      var x = clamp01(t);
      if (x === 0 || x === 1) return x;
      var c1 = 0.9;
      return 1 + (c1 + 1) * Math.pow(x - 1, 3) + c1 * Math.pow(x - 1, 2);
    }

    function easeInOut(t) {
      var x = clamp01(t);
      return x < 0.5 ? 4 * x * x * x : 1 - Math.pow(-2 * x + 2, 3) / 2;
    }

    function n1(v) { return Math.round(v * 10) / 10; }

    function sheetD(ys, W, H, off) {
      var d = "M-20 -20L" + (W + 20) + " -20";
      for (var i = ys.length - 1; i >= 0; i--) {
        d += "L" + n1(XS[i] * W) + " " + n1(ys[i] * H - (off ? off[i] : 0));
      }
      return d + "Z";
    }

    function flapPoly(ys, f, W, H, open) {
      var b = Math.min(ys.length - 1, f.at + f.span);
      var top = [];
      for (var k = f.at; k <= b; k++) top.push([XS[k] * W, ys[k] * H]);
      var A = top[0], B = top[top.length - 1];
      var mx = (A[0] + B[0]) / 2, my = (A[1] + B[1]) / 2;
      var L = f.len * H * Math.max(0, open);
      var tip = [mx + f.skew * L, my + f.dir * L];
      function side(P, Q, j0, j1) {
        var dx = Q[0] - P[0], dy = Q[1] - P[1];
        var len = Math.hypot(dx, dy) || 1;
        var nx = -dy / len, ny = dx / len;
        return [
          [P[0] + dx / 3 + nx * j0 * 0.22 * L, P[1] + dy / 3 + ny * j0 * 0.22 * L],
          [P[0] + (dx * 2) / 3 + nx * j1 * 0.22 * L, P[1] + (dy * 2) / 3 + ny * j1 * 0.22 * L]
        ];
      }
      return top.concat(side(B, tip, f.jag[0], f.jag[1]), [tip], side(tip, A, f.jag[2], f.jag[3]));
    }

    var state = {
      W: 0,
      H: 0,
      tear: makeTear(seed),
      isCompact: window.innerWidth <= 991,
      from: [],
      ys: [],
      mode: reduced ? "rest" : "wait",
      t0: 0,
      dur: 1,
      raf: 0,
      px: -1e4,
      py: -1e4,
      lift: [0, 0, 0, 0, 0, 0],
      stage: 0,
      busy: false
    };

    function drawFrame(now) {
      state.raf = 0;
      var W = state.W, H = state.H, tear = state.tear;
      if (!W || !H) return;
      var busy = false;
      var ys;
      var open = [1, 1, 1, 1, 1, 1];
      if (state.mode === "wait") {
        ys = tear.ys.map(function () { return START; });
        open = [0, 0, 0, 0, 0, 0];
      } else if (state.mode === "intro") {
        var p = Math.min(1, (now - state.t0) / state.dur);
        ys = tear.ys.map(function (y, i) { return START + (y - START) * easeTear((p - tear.lag[i]) / 0.5); });
        tear.flaps.forEach(function (f, k) { open[k] = easeTear((p - tear.lag[f.at] - 0.18) / 0.32); });
        if (p >= 1) state.mode = "rest";
        else busy = true;
      } else if (state.mode === "morph") {
        var mp = Math.min(1, (now - state.t0) / state.dur);
        ys = tear.ys.map(function (y, i) {
          var a = state.from[i] !== undefined ? state.from[i] : y;
          return a + (y - a) * easeInOut((mp - tear.lag[i] * 0.6) / 0.6);
        });
        for (var k = 0; k < FLAPS; k++) open[k] = easeTear((mp - 0.45) / 0.55);
        if (mp >= 1) state.mode = "rest";
        else busy = true;
      } else {
        ys = tear.ys;
      }
      state.ys = ys;

      tear.flaps.forEach(function (f, k) {
        var b = Math.min(ys.length - 1, f.at + f.span);
        var mx = ((XS[f.at] + XS[b]) / 2) * W;
        var my = ((ys[f.at] + ys[b]) / 2) * H;
        var target = reduced ? 0 : clamp01(1 - Math.hypot(state.px - mx, state.py - my) / (0.2 * Math.max(W, 520)));
        state.lift[k] += (target - state.lift[k]) * 0.14;
        if (Math.abs(target - state.lift[k]) > 0.003) busy = true;
        open[k] *= 1 + 0.32 * state.lift[k];
      });

      sheetPath.setAttribute("d", sheetD(ys, W, H, tear.rim));
      rimPath.setAttribute("d", sheetD(ys, W, H));
      for (var fk = 0; fk < FLAPS; fk++) {
        var el = document.getElementById("tpfFlap" + fk);
        var g = document.getElementById("tpfFlapGrad" + fk);
        var fl = tear.flaps[fk];
        if (!el || !g || !fl) continue;
        if (open[fk] < 0.01) {
          el.setAttribute("d", "");
          continue;
        }
        var pts = flapPoly(ys, fl, W, H, open[fk]);
        el.setAttribute("d", "M" + pts.map(function (pt) { return n1(pt[0]) + " " + n1(pt[1]); }).join("L") + "Z");
        var fb = Math.min(ys.length - 1, fl.at + fl.span);
        var tip = pts[fl.span + 3];
        g.setAttribute("x1", String(((XS[fl.at] + XS[fb]) / 2) * W));
        g.setAttribute("y1", String(((ys[fl.at] + ys[fb]) / 2) * H));
        g.setAttribute("x2", String(tip[0]));
        g.setAttribute("y2", String(tip[1]));
      }
      if (busy) state.raf = requestAnimationFrame(drawFrame);
    }

    function kick() {
      if (!state.raf && typeof requestAnimationFrame !== "undefined") {
        state.raf = requestAnimationFrame(drawFrame);
      }
    }

    function startOpening() {
      if (state.stage > 0) return;
      if (reduced || isStatic) {
        state.stage = 3;
        root.classList.add("s1", "s2", "s3");
        state.mode = "rest";
        kick();
        return;
      }
      state.stage = 1;
      root.classList.add("s1");
      window.setTimeout(function () {
        state.stage = 2;
        root.classList.add("s2");
      }, 560);
      window.setTimeout(function () {
        state.stage = 3;
        root.classList.add("s2", "s3", "is-hit");
        state.mode = "intro";
        state.t0 = performance.now();
        state.dur = 1450;
        kick();
      }, 1060);
      window.setTimeout(function () {
        root.classList.remove("is-hit");
      }, 1420);
    }

    if (typeof IntersectionObserver !== "undefined") {
      var obs = new IntersectionObserver(function (entries) {
        if (entries.some(function (e) { return e.isIntersecting; })) {
          startOpening();
          obs.disconnect();
        }
      }, { threshold: 0.18 });
      obs.observe(root);
    } else {
      startOpening();
    }

    root.addEventListener("pointermove", function (e) {
      if (reduced) return;
      var r = root.getBoundingClientRect();
      state.px = e.clientX - r.left;
      state.py = e.clientY - r.top;
      var tilt = Math.max(-9, Math.min(9, (state.px / r.width - 0.5) * 18));
      if (pinBtn) pinBtn.style.setProperty("--tilt", tilt.toFixed(2) + "deg");
      kick();
    });

    root.addEventListener("pointerleave", function () {
      state.px = state.py = -1e4;
      if (pinBtn) pinBtn.style.setProperty("--tilt", "0deg");
      kick();
    });

    if (pinBtn) {
      pinBtn.addEventListener("click", function () {
        if (state.busy || state.stage < 3) return;
        seed += 1;
        state.from = state.ys.length ? state.ys : state.tear.ys;
        state.tear = makeTear(seed);
        if (reduced) {
          state.mode = "rest";
          kick();
          return;
        }
        state.busy = true;
        pinBtn.setAttribute("data-pin", "lift");
        window.setTimeout(function () {
          state.mode = "morph";
          state.t0 = performance.now();
          state.dur = 1100;
          kick();
        }, 280);
        window.setTimeout(function () {
          pinBtn.setAttribute("data-pin", "stab");
        }, 1220);
        window.setTimeout(function () {
          pinBtn.removeAttribute("data-pin");
          state.busy = false;
        }, 1660);
      });
    }

    root.querySelectorAll(".tpf-mail[data-copy]").forEach(function (btn) {
      btn.addEventListener("click", function () {
        var val = btn.getAttribute("data-copy") || "";
        var msg = btn.getAttribute("data-toast-msg") || "Copied";
        var wrap = btn.closest(".tpf-mail-wrap");
        var localToast = wrap ? wrap.querySelector(".tpf-toast") : null;
        var showToast = function (text) {
          if (!localToast) return;
          localToast.textContent = text;
          localToast.classList.add("on");
          window.setTimeout(function () { localToast.classList.remove("on"); }, 1600);
        };
        if (navigator.clipboard && navigator.clipboard.writeText) {
          navigator.clipboard.writeText(val).then(function () { showToast(msg); }, function () { showToast(val); });
        } else {
          showToast(val);
        }
      });
    });

    if (clockEl) {
      var updateClock = function () {
        try {
          var fmt = new Intl.DateTimeFormat("en-GB", { hour: "2-digit", minute: "2-digit", hourCycle: "h23", timeZone: "Asia/Kolkata" });
          var parts = fmt.format(new Date()).split(":");
          clockEl.innerHTML = "IST " + parts[0] + "<i>:</i>" + parts[1];
        } catch (e) {
          clockEl.textContent = "IST";
        }
      };
      updateClock();
      window.setInterval(updateClock, 10000);
    }

    if (typeof ResizeObserver !== "undefined") {
      new ResizeObserver(function () {
        var nextCompact = window.innerWidth <= 991;
        if (nextCompact !== state.isCompact) {
          state.isCompact = nextCompact;
          state.tear = makeTear(seed);
        }
        state.W = root.clientWidth;
        state.H = root.clientHeight;
        svg.setAttribute("width", String(state.W));
        svg.setAttribute("height", String(state.H));
        svg.setAttribute("viewBox", "0 0 " + state.W + " " + state.H);
        kick();
      }).observe(root);
    }
  }

  /* -------------------------------------------------
   * 11. Manufacturing Process Stepper & Scroll-Spy
   * ------------------------------------------------- */
  function initProcessPipeline() {
    var btns = Array.prototype.slice.call(document.querySelectorAll(".process-step-btn"));
    var cards = Array.prototype.slice.call(document.querySelectorAll(".process-stage-card"));
    var fill = document.getElementById("processProgressFill");
    var railList = document.getElementById("processStagesList");
    var railFill = document.getElementById("processRailFill");
    if (!btns.length || !cards.length) return;

    function setActiveStep(idx) {
      btns.forEach(function (b, i) {
        var active = i === idx;
        b.classList.toggle("is-active", active);
        b.setAttribute("aria-selected", active ? "true" : "false");
      });
      cards.forEach(function (c, i) {
        c.classList.toggle("is-active", i === idx);
      });
      if (fill) {
        fill.style.width = (((idx + 1) / btns.length) * 100).toFixed(2) + "%";
      }
    }

    function updateScrollRail() {
      if (!railList || !railFill) return;
      var listRect = railList.getBoundingClientRect();
      var triggerY = window.innerHeight * 0.55;
      var total = Math.max(1, listRect.height);
      var raw = ((triggerY - listRect.top) / total) * 100;
      var pct = Math.max(0, Math.min(100, raw));
      railFill.style.height = pct.toFixed(2) + "%";

      var activeIdx = 0;
      cards.forEach(function (card, idx) {
        var rect = card.getBoundingClientRect();
        var center = rect.top + rect.height * 0.35;
        var reached = center <= triggerY || idx === 0;
        card.classList.toggle("is-reached", reached);
        if (center <= triggerY) {
          activeIdx = idx;
        }
      });
      setActiveStep(activeIdx);
    }

    btns.forEach(function (btn, idx) {
      btn.addEventListener("click", function () {
        setActiveStep(idx);
        var targetId = btn.getAttribute("data-target");
        var targetEl = targetId ? document.getElementById(targetId) : null;
        if (targetEl) {
          targetEl.scrollIntoView({ behavior: isStatic ? "auto" : "smooth", block: "start" });
        }
      });
    });

    var ticking = false;
    function onScrollOrResize() {
      if (ticking) return;
      ticking = true;
      window.requestAnimationFrame(function () {
        ticking = false;
        updateScrollRail();
      });
    }

    window.addEventListener("scroll", onScrollOrResize, { passive: true });
    window.addEventListener("resize", onScrollOrResize, { passive: true });
    updateScrollRail();
  }

  /* -------------------------------------------------
   * 12. Interactive 3D Global Export Delivery Globe (Three.js WebGL Earth)
   * ------------------------------------------------- */
  function initGlobalGlobe() {
    var canvas = document.getElementById("processGlobalGlobe");
    if (!canvas || typeof THREE === "undefined") return;

    var RAJKOT = { name: "Rajkot, India", lat: 22.3, lon: 70.8 };
    var DESTINATIONS = [
      { name: "USA", lat: 39.8, lon: -98.5 },
      { name: "Germany", lat: 51.1, lon: 10.4 },
      { name: "UK", lat: 54.0, lon: -2.0 },
      { name: "UAE", lat: 24.4, lon: 54.3 },
      { name: "Singapore", lat: 1.35, lon: 103.8 },
      { name: "Japan", lat: 36.2, lon: 138.2 },
      { name: "Australia", lat: -25.2, lon: 133.7 },
      { name: "Brazil", lat: -14.2, lon: -51.9 }
    ];

    function latLonToVec3(lat, lon, radius) {
      var phi = (90 - lat) * (Math.PI / 180);
      var theta = (lon + 180) * (Math.PI / 180);
      return new THREE.Vector3(
        -radius * Math.sin(phi) * Math.cos(theta),
        radius * Math.cos(phi),
        radius * Math.sin(phi) * Math.sin(theta)
      );
    }

    var renderer;
    try {
      renderer = new THREE.WebGLRenderer({ canvas: canvas, antialias: true, alpha: true, powerPreference: "high-performance" });
    } catch (e) {
      return;
    }
    renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));

    var scene = new THREE.Scene();
    var camera = new THREE.PerspectiveCamera(40, 1, 0.1, 100);
    camera.position.set(0, 0, 3.15);
    camera.lookAt(0, 0, 0);

    // Lighting for realistic 3D Earth relief
    var ambient = new THREE.AmbientLight(0xffffff, 0.72);
    scene.add(ambient);

    var sunLight = new THREE.DirectionalLight(0xfff5e4, 1.35);
    sunLight.position.set(5, 3, 4);
    scene.add(sunLight);

    var rimLight = new THREE.DirectionalLight(0xd6ad58, 0.45);
    rimLight.position.set(-4, -2, -3);
    scene.add(rimLight);

    var earthGroup = new THREE.Group();
    // Initial rotation so India faces the viewer
    earthGroup.rotation.y = Math.PI * 0.88;
    earthGroup.rotation.x = 0.18;
    scene.add(earthGroup);

    // Real Earth Sphere with NASA Blue Marble texture & topography bump map
    var loader = new THREE.TextureLoader();
    var earthMap = loader.load("assets/images/earth_blue_marble.jpg");
    var bumpMap = loader.load("assets/images/earth_topology.png");

    var earthGeo = new THREE.SphereGeometry(1, 64, 64);
    var earthMat = new THREE.MeshPhongMaterial({
      map: earthMap,
      bumpMap: bumpMap,
      bumpScale: 0.032,
      specular: new THREE.Color(0x2c3e50),
      shininess: 16
    });
    var earthMesh = new THREE.Mesh(earthGeo, earthMat);
    earthGroup.add(earthMesh);

    // Atmospheric Fresnel Glow Shell
    var atmosGeo = new THREE.SphereGeometry(1.045, 64, 64);
    var atmosMat = new THREE.ShaderMaterial({
      vertexShader: [
        "varying vec3 vNormal;",
        "void main() {",
        "  vNormal = normalize(normalMatrix * normal);",
        "  gl_Position = projectionMatrix * modelViewMatrix * vec4(position, 1.0);",
        "}"
      ].join("\n"),
      fragmentShader: [
        "varying vec3 vNormal;",
        "void main() {",
        "  float intensity = pow(0.66 - dot(vNormal, vec3(0.0, 0.0, 1.0)), 3.0);",
        "  gl_FragColor = vec4(0.35, 0.65, 1.0, 1.0) * intensity * 0.85;",
        "}"
      ].join("\n"),
      blending: THREE.AdditiveBlending,
      side: THREE.BackSide,
      transparent: true,
      depthWrite: false
    });
    var atmosMesh = new THREE.Mesh(atmosGeo, atmosMat);
    scene.add(atmosMesh);

    // Subtle 3D starfield backdrop
    var starVerts = [];
    for (var s = 0; s < 260; s++) {
      var sr = 4.5 + Math.random() * 6;
      var st = Math.random() * Math.PI * 2;
      var sp = Math.acos(2 * Math.random() - 1);
      starVerts.push(sr * Math.sin(sp) * Math.cos(st), sr * Math.sin(sp) * Math.sin(st), sr * Math.cos(sp));
    }
    var starGeo = new THREE.BufferGeometry();
    starGeo.setAttribute("position", new THREE.Float32BufferAttribute(starVerts, 3));
    var starMat = new THREE.PointsMaterial({ color: 0xe2e4e6, size: 0.025, transparent: true, opacity: 0.55 });
    scene.add(new THREE.Points(starGeo, starMat));

    // Rajkot Origin Marker + Pulsing Ring
    var originPos = latLonToVec3(RAJKOT.lat, RAJKOT.lon, 1.012);
    var originDot = new THREE.Mesh(
      new THREE.SphereGeometry(0.024, 16, 16),
      new THREE.MeshBasicMaterial({ color: 0xf28c28 })
    );
    originDot.position.copy(originPos);
    earthGroup.add(originDot);

    var pulseRingGeo = new THREE.RingGeometry(0.026, 0.042, 32);
    var pulseRingMat = new THREE.MeshBasicMaterial({ color: 0xf8e4ad, side: THREE.DoubleSide, transparent: true, opacity: 0.85 });
    var pulseRing = new THREE.Mesh(pulseRingGeo, pulseRingMat);
    pulseRing.position.copy(originPos);
    pulseRing.lookAt(originPos.clone().multiplyScalar(2));
    earthGroup.add(pulseRing);

    // 3D Great-Circle Export Arcs & Animated Cargo Pulses
    var pulses = [];
    DESTINATIONS.forEach(function (dest, idx) {
      var destPos = latLonToVec3(dest.lat, dest.lon, 1.01);
      var destDot = new THREE.Mesh(
        new THREE.SphereGeometry(0.017, 12, 12),
        new THREE.MeshBasicMaterial({ color: 0xd6ad58 })
      );
      destDot.position.copy(destPos);
      earthGroup.add(destDot);

      var mid = originPos.clone().add(destPos).multiplyScalar(0.5);
      var dist = originPos.distanceTo(destPos);
      mid.normalize().multiplyScalar(1.01 + dist * 0.28);

      var curve = new THREE.QuadraticBezierCurve3(originPos, mid, destPos);
      var arcGeo = new THREE.TubeGeometry(curve, 36, 0.0042, 6, false);
      var arcMat = new THREE.MeshBasicMaterial({ color: 0xd6ad58, transparent: true, opacity: 0.72 });
      earthGroup.add(new THREE.Mesh(arcGeo, arcMat));

      var cargoDot = new THREE.Mesh(
        new THREE.SphereGeometry(0.015, 12, 12),
        new THREE.MeshBasicMaterial({ color: 0xfff3b0 })
      );
      earthGroup.add(cargoDot);
      pulses.push({ curve: curve, mesh: cargoDot, phase: idx * 0.13 });
    });

    function syncRendererSize() {
      var rect = canvas.getBoundingClientRect();
      var w = Math.max(240, Math.round(rect.width || 440));
      renderer.setSize(w, w, false);
      camera.aspect = 1;
      camera.updateProjectionMatrix();
    }
    syncRendererSize();
    window.addEventListener("resize", syncRendererSize, { passive: true });

    // Drag to rotate + gentle inertia
    var dragging = false;
    var lastX = 0;
    var lastY = 0;
    canvas.addEventListener("pointerdown", function (e) {
      dragging = true;
      lastX = e.clientX;
      lastY = e.clientY;
      if (canvas.setPointerCapture) canvas.setPointerCapture(e.pointerId);
    });
    window.addEventListener("pointermove", function (e) {
      if (!dragging) return;
      var dx = e.clientX - lastX;
      var dy = e.clientY - lastY;
      lastX = e.clientX;
      lastY = e.clientY;
      earthGroup.rotation.y += dx * 0.0065;
      earthGroup.rotation.x = Math.max(-0.9, Math.min(0.9, earthGroup.rotation.x + dy * 0.005));
    });
    window.addEventListener("pointerup", function () { dragging = false; });

    function animate(now) {
      var t = now * 0.001;
      if (!dragging && !isStatic) {
        earthGroup.rotation.y += 0.0028;
      }

      if (!isStatic) {
        var ringCycle = (t * 0.85) % 1;
        var s = 1 + ringCycle * 1.6;
        pulseRing.scale.set(s, s, 1);
        pulseRingMat.opacity = 0.85 * (1 - ringCycle);

        for (var i = 0; i < pulses.length; i++) {
          var p = pulses[i];
          var u = (t * 0.32 + p.phase) % 1;
          p.mesh.position.copy(p.curve.getPointAt(u));
        }
      }

      renderer.render(scene, camera);
      if (!isStatic) {
        window.requestAnimationFrame(animate);
      }
    }

    if (isStatic) {
      earthMap.onUpdate = function () { renderer.render(scene, camera); };
      renderer.render(scene, camera);
    } else {
      window.requestAnimationFrame(animate);
    }
  }

  /* -------------------------------------------------
   * 13. Argent Loop Infinite Parallax Product Showcase (products.php)
   * ------------------------------------------------- */
  function initCatalogueMinimap() {
    var runway = document.getElementById("argentScrollRunway");
    var container = document.getElementById("argentParallax");
    var dataEl = document.getElementById("argentProductsData");
    var projectListEl = document.getElementById("argentProjectList");
    var minimapImgEl = document.getElementById("argentMinimapImg");
    var minimapInfoEl = document.getElementById("argentMinimapInfo");
    if (!runway || !container || !dataEl || !projectListEl || !minimapImgEl || !minimapInfoEl) return;

    var PROJECT_DATA = [];
    try {
      PROJECT_DATA = JSON.parse(dataEl.textContent || "[]");
    } catch (e) {
      return;
    }
    if (!PROJECT_DATA.length) return;

    var CONFIG = {
      LERP_FACTOR: 0.09,
      BUFFER_SIZE: 5
    };

    function lerp(start, end, factor) {
      return start + (end - start) * factor;
    }

    function getProjectData(index) {
      var clamped = Math.max(0, Math.min(PROJECT_DATA.length - 1, index));
      return PROJECT_DATA[clamped];
    }

    function getProjectNumber(index) {
      var clamped = Math.max(0, Math.min(PROJECT_DATA.length - 1, index));
      return String(clamped + 1).padStart(2, "0");
    }

    var state = {
      currentY: 0,
      targetY: 0,
      activeIdx: 0,
      stepScroll: 420,
      projectHeight: window.innerHeight,
      minimapHeight: 250
    };

    var projectsMap = new Map();
    var minimapMap = new Map();
    var infoMap = new Map();
    var renderedRange = { min: null, max: null };

    var specModal = document.getElementById("argentSpecModal");
    var specClose = document.getElementById("argentSpecClose");
    var specTitle = document.getElementById("argentSpecTitle");
    var specBody = document.getElementById("argentSpecBody");
    var specInquire = document.getElementById("argentSpecInquire");

    function openSpecModal(data) {
      if (!specModal) return;
      if (specTitle) specTitle.textContent = data.title;
      if (specBody) specBody.innerHTML = data.tableHtml;
      if (specInquire) specInquire.setAttribute("href", data.inquiryHref);
      specModal.hidden = false;
      if (typeof window.sgmcTrackGA === "function") {
        window.sgmcTrackGA("view_product_spec", { item_name: data.title || "" });
      }
    }
    if (specClose && specModal) {
      specClose.addEventListener("click", function () { specModal.hidden = true; });
      specModal.addEventListener("click", function (e) {
        if (e.target === specModal) specModal.hidden = true;
      });
    }

    function buildRange(min, max) {
      projectListEl.innerHTML = "";
      minimapImgEl.innerHTML = "";
      minimapInfoEl.innerHTML = "";
      projectsMap.clear();
      minimapMap.clear();
      infoMap.clear();

      for (var i = min; i <= max; i++) {
        (function (idx) {
          var data = getProjectData(idx);
          var num = getProjectNumber(idx);

          var proj = document.createElement("div");
          proj.className = "project";
          proj.innerHTML = '<img src="' + data.image + '" alt="' + data.title + '" />';
          projectListEl.appendChild(proj);
          projectsMap.set(idx, proj);

          var mImg = document.createElement("div");
          mImg.className = "minimap-img-item";
          mImg.innerHTML = '<img src="' + data.image + '" alt="' + data.title + '" />';
          minimapImgEl.appendChild(mImg);
          minimapMap.set(idx, mImg);

          var mInfo = document.createElement("div");
          mInfo.className = "minimap-item-info";
          mInfo.innerHTML =
            '<div class="minimap-item-info-row"><p class="minimap-item-num">' + num + '</p><p class="minimap-item-title">' + data.title + '</p></div>' +
            '<div class="minimap-item-info-row"><p class="minimap-item-meta">' + data.category + '</p><p class="minimap-item-year">' + data.year + '</p></div>' +
            '<p class="minimap-item-desc">' + data.description + '</p>' +
            '<div class="minimap-item-actions">' +
              '<button type="button" class="minimap-spec-btn">View Specifications</button>' +
              '<a href="' + data.inquiryHref + '" class="minimap-inquire-btn">Inquire About This Product</a>' +
            '</div>';
          mInfo.querySelector(".minimap-spec-btn").addEventListener("click", function () {
            openSpecModal(data);
          });
          minimapInfoEl.appendChild(mInfo);
          infoMap.set(idx, mInfo);
        })(i);
      }
    }

    function updateParallax(img, scroll, index, height) {
      if (!img) return;
      if (!img.dataset.parallaxCurrent) img.dataset.parallaxCurrent = "0";
      var current = parseFloat(img.dataset.parallaxCurrent);
      var target = (-scroll - index * height) * 0.2;
      current = lerp(current, target, 0.14);
      if (Math.abs(current - target) > 0.01) {
        img.style.transform = "translateY(" + current + "px) scale(1.5)";
        img.dataset.parallaxCurrent = String(current);
      }
    }

    function updatePositions() {
      var minimapY = (state.currentY * state.minimapHeight) / state.projectHeight;
      projectsMap.forEach(function (el, index) {
        var y = index * state.projectHeight + state.currentY;
        el.style.transform = "translateY(" + y + "px)";
        updateParallax(el.querySelector("img"), state.currentY, index, state.projectHeight);
      });
      minimapMap.forEach(function (el, index) {
        var y = index * state.minimapHeight + minimapY;
        el.style.transform = "translateY(" + y + "px)";
        updateParallax(el.querySelector("img"), minimapY, index, state.minimapHeight);
      });
      infoMap.forEach(function (el, index) {
        var y = index * state.minimapHeight + minimapY;
        el.style.transform = "translateY(" + y + "px)";
      });
    }

    var progressFill = document.getElementById("argentProgressFill");
    var snapTimer = null;
    var isTouching = false;
    var isProgrammaticSnap = false;

    function syncFromScroll() {
      var rect = runway.getBoundingClientRect();
      var totalRun = Math.max(1, (PROJECT_DATA.length - 1) * state.stepScroll);
      var progress = Math.max(0, Math.min(1, -rect.top / totalRun));
      state.activeIdx = Math.round(progress * (PROJECT_DATA.length - 1));
      state.targetY = -state.activeIdx * state.projectHeight;
      if (progressFill) {
        var pct = ((state.activeIdx + 1) / PROJECT_DATA.length) * 100;
        progressFill.style.width = pct.toFixed(2) + "%";
      }
    }

    function snapToNearestProduct() {
      if (isTouching || isProgrammaticSnap) return;
      var rect = runway.getBoundingClientRect();
      if (rect.top >= -8 || rect.bottom <= state.projectHeight + 8) return;
      var runwayTop = window.scrollY + rect.top;
      var targetTop = Math.round(runwayTop + state.activeIdx * state.stepScroll);
      if (Math.abs(window.scrollY - targetTop) <= 4) return;
      isProgrammaticSnap = true;
      window.scrollTo({
        top: targetTop,
        behavior: isStatic ? "auto" : "smooth"
      });
      window.setTimeout(function () {
        isProgrammaticSnap = false;
      }, 420);
    }

    function scheduleSnap() {
      if (snapTimer) window.clearTimeout(snapTimer);
      snapTimer = window.setTimeout(snapToNearestProduct, 120);
    }

    window.addEventListener("scroll", function () {
      if (!isProgrammaticSnap) scheduleSnap();
    }, { passive: true });

    window.addEventListener("touchstart", function () {
      isTouching = true;
      if (snapTimer) window.clearTimeout(snapTimer);
    }, { passive: true });

    window.addEventListener("touchend", function () {
      isTouching = false;
      scheduleSnap();
    }, { passive: true });

    function animationLoop() {
      syncFromScroll();
      if (isStatic) {
        state.currentY = state.targetY;
      } else {
        state.currentY += (state.targetY - state.currentY) * CONFIG.LERP_FACTOR;
      }

      var currentIndex = Math.max(0, Math.min(PROJECT_DATA.length - 1, Math.round(-state.targetY / state.projectHeight)));
      var min = Math.max(0, currentIndex - CONFIG.BUFFER_SIZE);
      var max = Math.min(PROJECT_DATA.length - 1, currentIndex + CONFIG.BUFFER_SIZE);
      if (min !== renderedRange.min || max !== renderedRange.max) {
        renderedRange.min = min;
        renderedRange.max = max;
        buildRange(min, max);
      }

      updatePositions();
      window.requestAnimationFrame(animationLoop);
    }

    function syncSize() {
      state.projectHeight = window.innerHeight;
      var isMobile = window.innerWidth <= 767;
      state.minimapHeight = isMobile ? 200 : 250;
      state.stepScroll = Math.max(260, Math.round(window.innerHeight * 0.45));
      container.style.height = state.projectHeight + "px";
      runway.style.height = ((PROJECT_DATA.length - 1) * state.stepScroll + state.projectHeight) + "px";
      syncFromScroll();
    }

    function scrollToSlide(idx) {
      var clamped = Math.max(0, Math.min(PROJECT_DATA.length - 1, idx));
      var runwayTop = window.scrollY + runway.getBoundingClientRect().top;
      window.scrollTo({
        top: runwayTop + clamped * state.stepScroll,
        behavior: isStatic ? "auto" : "smooth"
      });
    }

    var prevBtn = document.getElementById("argentPrevBtn");
    var nextBtn = document.getElementById("argentNextBtn");
    if (prevBtn) prevBtn.addEventListener("click", function () {
      if (state.activeIdx <= 0) {
        window.scrollTo({ top: 0, behavior: isStatic ? "auto" : "smooth" });
        return;
      }
      scrollToSlide(state.activeIdx - 1);
    });
    if (nextBtn) nextBtn.addEventListener("click", function () {
      if (state.activeIdx >= PROJECT_DATA.length - 1) {
        var qualitySec = document.getElementById("quality");
        if (qualitySec) qualitySec.scrollIntoView({ behavior: isStatic ? "auto" : "smooth", block: "start" });
        return;
      }
      scrollToSlide(state.activeIdx + 1);
    });

    window.addEventListener("resize", syncSize);
    syncSize();
    window.requestAnimationFrame(animationLoop);
  }

  document.addEventListener("DOMContentLoaded", function () {
    initHeader();
    initHeroSlider();
    initProductRangeSlider();
    initProductGallerySlider();
    initOdometers();
    initLightboxAndScrollTop();
    initForms();
    initScrollReveals();
    initProcessPipeline();
    initGlobalGlobe();
    initCatalogueMinimap();
    initTearFooter();
  });
})();
