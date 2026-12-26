(function (global) {
  "use strict";

  const BEM_PORTAL = (global.BEM_PORTAL = global.BEM_PORTAL || {});

  function initNewsListingPage() {
    const grid = document.getElementById("berita-page-grid");
    if (!grid || !BEM_PORTAL.DATA || !BEM_PORTAL.UI) return;

    const featuredContainer = document.getElementById("featured-news");
    const searchInput = document.getElementById("news-search");
    const emptyState = document.getElementById("news-empty-state");
    const countLabel = document.getElementById("news-count");
    const resetBtn = document.getElementById("news-reset-btn");
    const filterButtons = document.querySelectorAll("[data-news-filter]");

    const allNews = BEM_PORTAL.DATA.getNewsSorted();
    let activeCategory = "Semua";
    let searchQuery = "";

    function renderFeatured() {
      if (!featuredContainer) return;
      featuredContainer.innerHTML = "";
      if (allNews.length === 0) {
        featuredContainer.hidden = true;
        return;
      }
      featuredContainer.hidden = false;
      const featured = allNews.find(function (n) {
        return n.unggulan;
      }) || allNews[0];
      const card = document.createElement("article");
      card.className = "featured-article";

      const media = document.createElement("div");
      media.className = "featured-article__media";
      const img = document.createElement("img");
      img.src = BEM_PORTAL.UI.resolvePath(featured.lampiran_media || "assets/hero-campus-placeholder.svg");
      img.alt = "Ilustrasi berita unggulan (aset pengganti)";
      media.appendChild(img);

      const content = document.createElement("div");
      content.className = "featured-article__body";

      const meta = document.createElement("div");
      meta.className = "news-card__top";
      const badge = document.createElement("span");
      badge.className = "badge badge--gold";
      badge.textContent = "Berita Terbaru · " + featured.kategori_berita;
      const date = document.createElement("span");
      date.className = "news-card__date";
      date.textContent = featured.tgl_publikasi_display;
      meta.append(badge, date);

      const h2 = document.createElement("h2");
      h2.textContent = featured.judul;

      const p = document.createElement("p");
      p.textContent = featured.ringkasan;

      const link = document.createElement("a");
      link.href = "detail-berita.html?id=" + encodeURIComponent(featured.id_profil);
      link.className = "btn btn--navy btn--sm";
      link.textContent = "Baca Artikel Lengkap";

      content.append(meta, h2, p, link);
      card.append(media, content);
      featuredContainer.appendChild(card);
    }

    function renderList() {
      const normalizedQuery = searchQuery.trim().toLowerCase();
      const filtered = allNews.filter(function (item) {
        const matchCat = activeCategory === "Semua" || item.kategori_berita === activeCategory;
        const matchQuery =
          !normalizedQuery ||
          item.judul.toLowerCase().includes(normalizedQuery) ||
          item.ringkasan.toLowerCase().includes(normalizedQuery) ||
          item.isi_konten.toLowerCase().includes(normalizedQuery);
        return matchCat && matchQuery;
      });

      grid.innerHTML = "";

      if (countLabel) {
        countLabel.textContent = "Menampilkan " + filtered.length + " dari " + allNews.length + " publikasi";
      }

      if (emptyState) {
        emptyState.hidden = filtered.length > 0;
      }

      filtered.forEach(function (item) {
        const card = document.createElement("article");
        card.className = "news-card";

        const top = document.createElement("div");
        top.className = "news-card__top";

        const badge = document.createElement("span");
        badge.className = "badge badge--navy";
        badge.textContent = item.kategori_berita;

        const date = document.createElement("span");
        date.className = "news-card__date";
        date.textContent = item.tgl_publikasi_display;

        top.append(badge, date);

        const title = document.createElement("h3");
        title.textContent = item.judul;

        const excerpt = document.createElement("p");
        excerpt.textContent = item.ringkasan;

        const link = document.createElement("a");
        link.href = "detail-berita.html?id=" + encodeURIComponent(item.id_profil);
        link.className = "btn btn--ghost-dark btn--sm";
        link.textContent = "Baca Selengkapnya";

        card.append(top, title, excerpt, link);
        grid.appendChild(card);
      });
    }

    filterButtons.forEach(function (btn) {
      btn.addEventListener("click", function () {
        activeCategory = btn.getAttribute("data-news-filter") || "Semua";
        filterButtons.forEach(function (b) {
          b.classList.toggle("is-active", b === btn);
        });
        renderList();
      });
    });

    if (searchInput) {
      searchInput.addEventListener("input", function () {
        searchQuery = searchInput.value;
        renderList();
      });
    }

    if (resetBtn) {
      resetBtn.addEventListener("click", function () {
        activeCategory = "Semua";
        searchQuery = "";
        if (searchInput) searchInput.value = "";
        filterButtons.forEach(function (b) {
          b.classList.toggle("is-active", b.getAttribute("data-news-filter") === "Semua");
        });
        renderList();
      });
    }

    renderFeatured();
    renderList();
  }

  function initNewsDetailPage() {
    const container = document.getElementById("article-detail");
    if (!container || !BEM_PORTAL.DATA || !BEM_PORTAL.UI) return;

    const params = new URLSearchParams(global.location.search);
    const rawId = String(params.get("id") || "").trim();
    const idParam = /^\d+$/.test(rawId) ? parseInt(rawId, 10) : null;
    const allNews = BEM_PORTAL.DATA.getNewsSorted();
    const article = idParam
      ? allNews.find(function (item) {
          return item.id_profil === idParam;
        })
      : null;

    const breadcrumbTitle = document.getElementById("breadcrumb-article-title");
    const relatedContainer = document.getElementById("related-news");
    const relatedSection = document.getElementById("related-news-section");

    container.innerHTML = "";

    if (!article) {
      if (breadcrumbTitle) breadcrumbTitle.textContent = "Artikel Tidak Ditemukan";
      if (relatedSection) relatedSection.hidden = true;

      const empty = document.createElement("div");
      empty.className = "empty-state";

      const h1 = document.createElement("h1");
      h1.textContent = "Artikel Berita Tidak Ditemukan";
      const p = document.createElement("p");
      p.textContent =
        "Tautan artikel yang dibuka tidak valid atau data publikasi belum tersedia pada daftar berita.";
      const backLink = document.createElement("a");
      backLink.href = "berita.html";
      backLink.className = "btn btn--navy";
      backLink.textContent = "Kembali ke Daftar Berita";

      empty.append(h1, p, backLink);
      container.appendChild(empty);
      return;
    }

    document.title = article.judul + " — BEM UNSAP";
    if (breadcrumbTitle) breadcrumbTitle.textContent = article.judul;

    const header = document.createElement("header");
    header.className = "article-header";

    const metaTop = document.createElement("div");
    metaTop.className = "article-meta";
    const catBadge = document.createElement("span");
    catBadge.className = "badge badge--navy";
    catBadge.textContent = article.kategori_berita;
    const dateSpan = document.createElement("span");
    dateSpan.textContent = article.tgl_publikasi_display;
    const authorSpan = document.createElement("span");
    authorSpan.textContent = "Oleh: " + (article.penulis || "BEM UNSAP");
    metaTop.append(catBadge, dateSpan, authorSpan);

    const h1 = document.createElement("h1");
    h1.textContent = article.judul;
    header.append(metaTop, h1);

    const figure = document.createElement("figure");
    figure.className = "article-figure";
    const img = document.createElement("img");
    img.src = BEM_PORTAL.UI.resolvePath(article.lampiran_media || "assets/hero-campus-placeholder.svg");
    img.alt = "Ilustrasi berita (aset pengganti hingga foto resmi tersedia)";
    const figcaption = document.createElement("figcaption");
    figcaption.textContent = "Ilustrasi kegiatan BEM Universitas Sebelas April (dokumentasi foto resmi belum tersedia).";
    figure.append(img, figcaption);

    const body = document.createElement("div");
    body.className = "article-body";
    article.isi_konten.split("\n\n").forEach(function (paragraphText) {
      const p = document.createElement("p");
      p.textContent = paragraphText;
      body.appendChild(p);
    });

    const footerActions = document.createElement("div");
    footerActions.className = "article-actions";
    const backBtn = document.createElement("a");
    backBtn.href = "berita.html";
    backBtn.className = "btn btn--ghost-dark";
    backBtn.textContent = "← Kembali ke Semua Berita";
    footerActions.appendChild(backBtn);

    container.append(header, figure, body, footerActions);

    if (relatedContainer && relatedSection) {
      const related = allNews
        .filter(function (item) {
          return item.id_profil !== article.id_profil;
        })
        .slice(0, 2);

      relatedContainer.innerHTML = "";
      relatedSection.hidden = related.length === 0;

      related.forEach(function (rel) {
        const card = document.createElement("article");
        card.className = "news-card";

        const top = document.createElement("div");
        top.className = "news-card__top";
        const badge = document.createElement("span");
        badge.className = "badge badge--navy";
        badge.textContent = rel.kategori_berita;
        const date = document.createElement("span");
        date.className = "news-card__date";
        date.textContent = rel.tgl_publikasi_display;
        top.append(badge, date);

        const h3 = document.createElement("h3");
        h3.textContent = rel.judul;

        const p = document.createElement("p");
        p.textContent = rel.ringkasan;

        const link = document.createElement("a");
        link.href = "detail-berita.html?id=" + encodeURIComponent(rel.id_profil);
        link.className = "btn btn--ghost-dark btn--sm";
        link.textContent = "Baca Artikel";

        card.append(top, h3, p, link);
        relatedContainer.appendChild(card);
      });
    }
  }

  document.addEventListener("DOMContentLoaded", function () {
    initNewsListingPage();
    initNewsDetailPage();
  });
})(window);
