(function (global) {
  "use strict";

  const BEM_PORTAL = (global.BEM_PORTAL = global.BEM_PORTAL || {});

  // --- PERBAIKAN: Simpan referensi data mentah sebelum diubah menjadi getter ---
  const RAW_INITIAL_TEMPLATES = (BEM_PORTAL.DATA && BEM_PORTAL.DATA.INFORMASI_RUANGAN) ? BEM_PORTAL.DATA.INFORMASI_RUANGAN : [];
  const RAW_INITIAL_PROFIL = (BEM_PORTAL.DATA && BEM_PORTAL.DATA.PROFIL_BEM) ? BEM_PORTAL.DATA.PROFIL_BEM : [];
  const RAW_INITIAL_CABINET = (BEM_PORTAL.DATA && BEM_PORTAL.DATA.CABINET_IDENTITY) ? BEM_PORTAL.DATA.CABINET_IDENTITY : null;
  // -----------------------------------------------------------------------------

  const STATE_KEY_V3 = "bem_unsap_portal_state_v3";
  const LEGACY_STATE_KEY_V1 = "bem_unsap_phase2_state_v1";
  const SESSION_KEY = "bem_unsap_demo_session_v1";
  const IDB_NAME = "bem_unsap_demo_files_v1";
  const IDB_STORE = "pdf_blobs";
  const DEMO_SYNTHETIC_PASSCODE = "demo1234";

  let memoryState = null;
  let memorySession = null;

  function cloneDeep(obj) {
    return JSON.parse(JSON.stringify(obj));
  }

  function pad2(n) {
    return String(n).padStart(2, "0");
  }

  function nowJakartaIso() {
    const d = new Date();
    return (
      d.getFullYear() +
      "-" +
      pad2(d.getMonth() + 1) +
      "-" +
      pad2(d.getDate()) +
      " " +
      pad2(d.getHours()) +
      ":" +
      pad2(d.getMinutes()) +
      ":" +
      pad2(d.getSeconds())
    );
  }

  function formatDateTimeWIB(isoDateTime) {
    if (!isoDateTime) return "-";
    const parts = String(isoDateTime).split(" ");
    const datePart = parts[0] || "";
    const timePart = (parts[1] || "00:00:00").slice(0, 5);
    const datePieces = datePart.split("-");
    if (datePieces.length !== 3) return isoDateTime;
    const months = ["Jan", "Feb", "Mar", "Apr", "Mei", "Jun", "Jul", "Agu", "Sep", "Okt", "Nov", "Des"];
    const mIdx = parseInt(datePieces[1], 10) - 1;
    const day = parseInt(datePieces[2], 10);
    return day + " " + (months[mIdx] || datePieces[1]) + " " + datePieces[0] + ", " + timePart + " WIB";
  }

  function formatDateShortDisplay(isoDate, timeLabel) {
    if (!isoDate) return "";
    const pieces = String(isoDate).split("-");
    if (pieces.length !== 3) return isoDate;
    const months = ["Jan", "Feb", "Mar", "Apr", "Mei", "Jun", "Jul", "Agu", "Sep", "Okt", "Nov", "Des"];
    const mIdx = parseInt(pieces[1], 10) - 1;
    const day = pad2(parseInt(pieces[2], 10));
    const base = day + " " + (months[mIdx] || pieces[1]) + " " + pieces[0];
    return timeLabel ? base + " · " + timeLabel : base;
  }

  function isAdminRoleName(roleName) {
    return roleName === "admin" || roleName === "admin_bem";
  }

  function isOrmawaRoleName(roleName) {
    return roleName === "ormawa" || roleName === "pengurus_ormawa";
  }

  function canonicalizeRoleName(roleName, idRole) {
    if (idRole === 1 || isAdminRoleName(roleName)) return "admin";
    if (idRole === 2 || isOrmawaRoleName(roleName)) return "ormawa";
    return "mahasiswa";
  }

  function parseStrictPositiveInt(value) {
    const str = String(value || "").trim();
    if (!/^\d+$/.test(str)) return null;
    const num = parseInt(str, 10);
    return num > 0 ? num : null;
  }

  function buildInitialState() {
    const pubData = BEM_PORTAL.DATA || {};
    const ormData = BEM_PORTAL.ORMAWA_DATA || {};

    // --- PERBAIKAN: Gunakan data mentah (RAW_...) agar tidak terjadi infinite loop ---
    const rawProfil = cloneDeep(RAW_INITIAL_PROFIL || []);
    const profilList = rawProfil.map(function (item, idx) {
      return Object.assign(
        {
          id_user: 1,
          is_published: true,
          urutan: idx + 1
        },
        item
      );
    });

    const rawTemplates = cloneDeep(RAW_INITIAL_TEMPLATES || []);
    const templatesList = rawTemplates.map(function (item) {
      return Object.assign(
        {
          id_user: 1,
          is_published: true
        },
        item
      );
    });

    const cabinetIdentity = cloneDeep(
      RAW_INITIAL_CABINET || {
        nama_organisasi: "Badan Eksekutif Mahasiswa Universitas Sebelas April (BEM UNSAP)",
        nama_kabinet: "Kabinet BEM UNSAP (Identitas Resmi Menunggu Penetapan)",
        periode: "Periode Kepengurusan 2026 / 2027",
        pengenalan: ""
      }
    );
    // -----------------------------------------------------------------------------

    const users = cloneDeep(ormData.INITIAL_USERS || []);
    const surat = cloneDeep(ormData.INITIAL_SURAT_ORMAWA || []);
    const tracking = cloneDeep(ormData.INITIAL_TRACKING_SURAT || []);

    return {
      version: 3,
      migrated_from: null,
      cabinet_identity: cabinetIdentity,
      users: users,
      profil_bem: profilList,
      informasi_ruangan: templatesList,
      surat_ormawa: surat,
      tracking_surat: tracking,
      documents_meta: {},
      notification_reads: {}
    };
  }

  function migrateFromLegacyV1(legacyV1) {
    const base = buildInitialState();
    if (legacyV1 && Array.isArray(legacyV1.users)) {
      base.users = cloneDeep(legacyV1.users);
    }
    if (legacyV1 && Array.isArray(legacyV1.surat_ormawa)) {
      base.surat_ormawa = cloneDeep(legacyV1.surat_ormawa);
    }
    if (legacyV1 && Array.isArray(legacyV1.tracking_surat)) {
      base.tracking_surat = cloneDeep(legacyV1.tracking_surat);
    }
    base.migrated_from = "bem_unsap_phase2_state_v1";
    base.notification_reads = {};
    return base;
  }

  function ensureStateDefaults(state) {
    if (!state || typeof state !== "object") return state;
    if (!state.documents_meta || typeof state.documents_meta !== "object") state.documents_meta = {};
    if (!state.notification_reads || typeof state.notification_reads !== "object") state.notification_reads = {};

    // Non-destructively upgrade cached legacy display text & classifications without losing user data
    if (Array.isArray(state.users)) {
      state.users.forEach(function (u) {
        if (u.nama_lengkap === "Admin Sekretariat BEM (Demo)") u.nama_lengkap = "Admin Sekretariat BEM";
        if (u.nama_lengkap === "Raka Pratama (Demo)") u.nama_lengkap = "Raka Pratama";
        if (u.nama_lengkap === "Nadia Kusuma (Demo)") u.nama_lengkap = "Nadia Kusuma";
        if (u.asal_organisasi === "HIMA Sistem Informasi (HIMASI)") u.asal_organisasi = "Ormawa Sistem Informasi";
        if (u.asal_organisasi === "UKM Seni & Musik") u.asal_organisasi = "Ormawa Seni & Musik";
      });
    }
    if (state.cabinet_identity && typeof state.cabinet_identity === "object") {
      if (/Data Demo|Menunggu Penetapan/i.test(state.cabinet_identity.nama_kabinet || "")) {
        state.cabinet_identity.nama_kabinet = "Kabinet BEM UNSAP";
      }
      if (/Simulasi Pratinjau/i.test(state.cabinet_identity.periode || "")) {
        state.cabinet_identity.periode = "Periode Kepengurusan 2026 / 2027";
      }
      if (state.cabinet_identity.pengenalan) {
        state.cabinet_identity.pengenalan = state.cabinet_identity.pengenalan.replace(/HIMA dan UKM/g, "organisasi mahasiswa (Ormawa)");
      }
    }
    if (Array.isArray(state.profil_bem)) {
      state.profil_bem.forEach(function (p) {
        if (typeof p.judul === "string") {
          p.judul = p.judul.replace(/^\[Contoh\]\s*/i, "").replace(/\s*\((Contoh Demo|Contoh|Demo|Placeholder)\)/gi, "").replace(/HIMA\s*&\s*UKM/g, "Ormawa");
        }
        if (typeof p.divisi === "string") {
          p.divisi = p.divisi.replace(/\s*·\s*Data Demo/gi, "");
        }
        if (typeof p.penulis === "string") {
          p.penulis = p.penulis.replace(/\s*\(Demo\)/gi, "");
        }
        if (typeof p.lokasi === "string") {
          p.lokasi = p.lokasi.replace(/\s*\(Contoh\)/gi, "");
        }
        if (typeof p.email_demo === "string" && /@demo\.unsap\.ac\.id/i.test(p.email_demo)) {
          p.email_demo = "Alamat email resmi sekretariat akan diperbarui oleh Admin BEM";
        }
        if (typeof p.isi_konten === "string") {
          p.isi_konten = p.isi_konten
            .replace(/HIMA\s*(?:dan|&|atau)\s*UKM/gi, "Ormawa")
            .replace(/contoh format surat/gi, "template surat");
        }
      });
    }
    if (Array.isArray(state.surat_ormawa)) {
      state.surat_ormawa.forEach(function (s) {
        if (typeof s.nomor_surat === "string") {
          s.nomor_surat = s.nomor_surat.replace(/HIMASI-FTI/g, "ORM-SI").replace(/UKM-SM/g, "ORM-SM");
        }
        if (s.perihal === "Undangan Pelantikan Pengurus HIMASI Periode 2026/2027") {
          s.perihal = "Undangan Pelantikan Pengurus Ormawa Sistem Informasi Periode 2026/2027";
        }
      });
    }
    if (Array.isArray(state.informasi_ruangan)) {
      state.informasi_ruangan.forEach(function (t) {
        if (typeof t.judul_template === "string") {
          t.judul_template = t.judul_template.replace(/^Contoh\s+/i, "");
        }
        if (typeof t.tgl_diperbarui_display === "string") {
          t.tgl_diperbarui_display = t.tgl_diperbarui_display.replace(/\s*\((Contoh|Demo)\)/gi, "");
        }
        if (t.status_dokumen === "Contoh Demo — Belum Disahkan Fakultas") {
          t.status_dokumen = "Format Rujukan — Belum Disahkan Fakultas";
        }
      });
    }
    return state;
  }

  function saveState(state) {
    ensureStateDefaults(state);
    memoryState = state;
    try {
      global.localStorage.setItem(STATE_KEY_V3, JSON.stringify(state));
      if (typeof global.dispatchEvent === "function" && typeof global.CustomEvent === "function") {
        global.dispatchEvent(new global.CustomEvent("bem:state-updated"));
      }
      return { ok: true };
    } catch (_err) {
      return { ok: false, error: "Gagal menyimpan data ke penyimpanan lokal peramban." };
    }
  }

  function loadState() {
    if (memoryState) {
      try {
        const raw = global.localStorage.getItem(STATE_KEY_V3);
        if (raw) {
          const parsed = JSON.parse(raw);
          if (parsed && parsed.version === 3) {
            memoryState = ensureStateDefaults(parsed);
            return memoryState;
          }
        }
      } catch (_err) {
        return ensureStateDefaults(memoryState);
      }
      return ensureStateDefaults(memoryState);
    }

    try {
      const rawV3 = global.localStorage.getItem(STATE_KEY_V3);
      if (rawV3) {
        const parsedV3 = JSON.parse(rawV3);
        if (parsedV3 && parsedV3.version === 3 && Array.isArray(parsedV3.surat_ormawa)) {
          memoryState = ensureStateDefaults(parsedV3);
          return memoryState;
        }
      }

      const rawV1 = global.localStorage.getItem(LEGACY_STATE_KEY_V1);
      if (rawV1) {
        const parsedV1 = JSON.parse(rawV1);
        if (parsedV1 && parsedV1.version === 1) {
          const migrated = migrateFromLegacyV1(parsedV1);
          saveState(migrated);
          return migrated;
        }
      }
    } catch (_err) {
      // Ignore storage exceptions
    }

    const fresh = buildInitialState();
    saveState(fresh);
    return fresh;
  }

  function loadSession() {
    try {
      const raw = global.sessionStorage.getItem(SESSION_KEY);
      if (raw) {
        const parsed = JSON.parse(raw);
        if (parsed && typeof parsed.id_user === "number") {
          memorySession = parsed;
          return parsed;
        }
      }
    } catch (_err) {
      return memorySession;
    }
    return null;
  }

  function saveSession(sessionObj) {
    memorySession = sessionObj;
    try {
      if (sessionObj) {
        global.sessionStorage.setItem(SESSION_KEY, JSON.stringify(sessionObj));
      } else {
        global.sessionStorage.removeItem(SESSION_KEY);
      }
    } catch (_err) {
      // Non-fatal
    }
  }

  // =========================================================================
  // IndexedDB Synthetic Document Storage (Non-production browser cache)
  // =========================================================================
  function openFilesDb() {
    return new Promise(function (resolve, reject) {
      if (!global.indexedDB) {
        reject(new Error("IndexedDB tidak tersedia di peramban ini."));
        return;
      }
      try {
        const req = global.indexedDB.open(IDB_NAME, 1);
        req.onupgradeneeded = function () {
          const db = req.result;
          if (!db.objectStoreNames.contains(IDB_STORE)) {
            db.createObjectStore(IDB_STORE);
          }
        };
        req.onsuccess = function () {
          resolve(req.result);
        };
        req.onerror = function () {
          reject(req.error || new Error("Gagal membuka penyimpanan dokumen lokal."));
        };
      } catch (err) {
        reject(err);
      }
    });
  }

  function saveDocumentBlob(docKey, fileOrBlob, meta) {
    return openFilesDb()
      .then(function (db) {
        return new Promise(function (resolve) {
          const tx = db.transaction(IDB_STORE, "readwrite");
          tx.objectStore(IDB_STORE).put(fileOrBlob, docKey);
          tx.oncomplete = function () {
            db.close();
            if (meta) {
              const state = loadState();
              state.documents_meta = state.documents_meta || {};
              state.documents_meta[docKey] = Object.assign({ doc_id: docKey }, meta);
              saveState(state);
            }
            resolve(true);
          };
          tx.onerror = function () {
            db.close();
            resolve(false);
          };
        });
      })
      .catch(function () {
        return false;
      });
  }

  function getDocumentBlob(docKey) {
    return openFilesDb()
      .then(function (db) {
        return new Promise(function (resolve) {
          const tx = db.transaction(IDB_STORE, "readonly");
          const req = tx.objectStore(IDB_STORE).get(docKey);
          req.onsuccess = function () {
            db.close();
            resolve(req.result instanceof Blob ? req.result : null);
          };
          req.onerror = function () {
            db.close();
            resolve(null);
          };
        });
      })
      .catch(function () {
        return null;
      });
  }

  function getLocalPdfBlobUrl(docKey) {
    return getDocumentBlob(docKey).then(function (blob) {
      return blob ? URL.createObjectURL(blob) : null;
    });
  }

  function clearAllDocumentBlobs() {
    return openFilesDb()
      .then(function (db) {
        return new Promise(function (resolve) {
          const tx = db.transaction(IDB_STORE, "readwrite");
          tx.objectStore(IDB_STORE).clear();
          tx.oncomplete = function () {
            db.close();
            resolve(true);
          };
          tx.onerror = function () {
            db.close();
            resolve(false);
          };
        });
      })
      .catch(function () {
        return false;
      });
  }

  function checkDocumentAvailable(fileRef) {
    if (!fileRef) return Promise.resolve({ available: false, reason: "Referensi berkas kosong." });
    if (String(fileRef).indexOf("local-idb://") === 0) {
      return getDocumentBlob(fileRef).then(function (blob) {
        if (!blob) {
          return {
            available: false,
            reason: "Berkas unggahan lokal tidak ditemukan di IndexedDB peramban."
          };
        }
        return { available: true, blob: blob, isLocalIdb: true };
      });
    }
    return Promise.resolve({ available: true, staticPath: fileRef, isLocalIdb: false });
  }

  // =========================================================================
  // Auth & User Lookups
  // =========================================================================
  function getUserById(idUser) {
    const state = loadState();
    const user = state.users.find(function (u) {
      return u.id_user === idUser;
    });
    if (!user) return null;
    const role = (BEM_PORTAL.ORMAWA_DATA && BEM_PORTAL.ORMAWA_DATA.ROLES || []).find(function (r) {
      return r.id_role === user.id_role;
    });
    const canonRole = canonicalizeRoleName(role ? role.nama_role : null, user.id_role);
    return Object.assign({}, user, {
      nama_role: canonRole,
      label_role: canonRole === "admin" ? "Admin BEM" : "Pengurus Ormawa",
      role_deskripsi: role ? role.deskripsi : ""
    });
  }

  function getAllUsers() {
    const state = loadState();
    return state.users.map(function (u) {
      const role = (BEM_PORTAL.ORMAWA_DATA && BEM_PORTAL.ORMAWA_DATA.ROLES || []).find(function (r) {
        return r.id_role === u.id_role;
      });
      const canonRole = canonicalizeRoleName(role ? role.nama_role : null, u.id_role);
      return Object.assign({}, u, {
        nama_role: canonRole,
        label_role: canonRole === "admin" ? "Admin BEM" : "Pengurus Ormawa"
      });
    });
  }

  function getOrmawaAccounts() {
    return getAllUsers().filter(function (u) {
      return u.id_role === 2;
    });
  }

  function loginDemo(emailInput, passwordInput) {
    const email = String(emailInput || "").trim().toLowerCase();
    const password = String(passwordInput || "");
    const state = loadState();
    const fixtures = (BEM_PORTAL.ORMAWA_DATA && BEM_PORTAL.ORMAWA_DATA.DEMO_AUTH_FIXTURES) || {};

    const matchedUser = state.users.find(function (u) {
      return String(u.email || "").trim().toLowerCase() === email;
    });

    if (!matchedUser) {
      return {
        ok: false,
        reason: "invalid_credentials",
        message: "Email atau kata sandi akun tidak sesuai."
      };
    }

    const fixtureMatch = Object.values(fixtures).find(function (fx) {
      return fx.email === email;
    });
    const expectedPass = fixtureMatch ? fixtureMatch.demo_pass : DEMO_SYNTHETIC_PASSCODE;

    if (password !== expectedPass) {
      return {
        ok: false,
        reason: "invalid_credentials",
        message: "Email atau kata sandi akun tidak sesuai."
      };
    }

    if (!matchedUser.is_active) {
      return {
        ok: false,
        reason: "inactive",
        message: "Akun ini sedang dinonaktifkan oleh Admin BEM dan tidak dapat mengakses sesi."
      };
    }

    const role = (BEM_PORTAL.ORMAWA_DATA && BEM_PORTAL.ORMAWA_DATA.ROLES || []).find(function (r) {
      return r.id_role === matchedUser.id_role;
    });
    const canonRole = canonicalizeRoleName(role ? role.nama_role : null, matchedUser.id_role);

    if (!role || (!isOrmawaRoleName(canonRole) && !isAdminRoleName(canonRole))) {
      return {
        ok: false,
        reason: "invalid_role",
        message: "Peran akun tidak valid untuk akses terautentikasi portal."
      };
    }

    const sessionData = {
      id_user: matchedUser.id_user,
      id_role: matchedUser.id_role,
      nama_role: canonRole,
      email: matchedUser.email,
      login_at: nowJakartaIso()
    };
    saveSession(sessionData);

    return {
      ok: true,
      user: getUserById(matchedUser.id_user),
      role: Object.assign({}, role, { nama_role: canonRole }),
      session: sessionData
    };
  }

  function logoutDemo(redirectToPublic) {
    saveSession(null);
    if (redirectToPublic && BEM_PORTAL.UI) {
      global.location.href = BEM_PORTAL.UI.resolvePath("index.html");
    }
  }

  function getCurrentDemoUser() {
    const session = loadSession();
    if (!session) return null;
    const user = getUserById(session.id_user);
    if (!user || !user.is_active) {
      saveSession(null);
      return null;
    }
    return user;
  }

  function requireOrmawaSession() {
    const user = getCurrentDemoUser();
    if (!user) {
      const loginUrl = BEM_PORTAL.UI ? BEM_PORTAL.UI.resolvePath("index.html?login=required") : "../index.html?login=required";
      global.location.href = loginUrl;
      return null;
    }
    if (!isOrmawaRoleName(user.nama_role)) {
      const target = isAdminRoleName(user.nama_role) ? "admin/dashboard.html" : "index.html?login=required";
      global.location.href = BEM_PORTAL.UI ? BEM_PORTAL.UI.resolvePath(target) : "../" + target;
      return null;
    }
    return user;
  }

  function requireAdminSession() {
    const user = getCurrentDemoUser();
    if (!user) {
      const loginUrl = BEM_PORTAL.UI ? BEM_PORTAL.UI.resolvePath("index.html?login=required") : "../index.html?login=required";
      global.location.href = loginUrl;
      return null;
    }
    if (!isAdminRoleName(user.nama_role)) {
      return { unauthorized: true, user: user };
    }
    return user;
  }

  // =========================================================================
  // Letters & Shared Workflow Service
  // =========================================================================
  function getUserDisplayName(idUser) {
    const u = getUserById(idUser);
    if (!u) return "Sistem";
    if (u.id_role === 1) return "Admin BEM (" + u.nama_lengkap + ")";
    return u.asal_organisasi ? u.nama_lengkap + " — " + u.asal_organisasi : u.nama_lengkap;
  }

  function enrichLetter(letter) {
    const owner = getUserById(letter.id_user);
    return Object.assign({}, letter, {
      asal_organisasi: owner ? owner.asal_organisasi || "-" : "-",
      nama_pengaju: owner ? owner.nama_lengkap : "-",
      owner_is_active: owner ? owner.is_active : false
    });
  }

  function getLettersByUser(idUser) {
    const state = loadState();
    return state.surat_ormawa
      .filter(function (s) {
        return s.id_user === idUser;
      })
      .map(enrichLetter)
      .sort(function (a, b) {
        return b.tgl_pengajuan.localeCompare(a.tgl_pengajuan) || b.id_surat - a.id_surat;
      });
  }

  function getAllLetters() {
    const state = loadState();
    return state.surat_ormawa
      .map(enrichLetter)
      .sort(function (a, b) {
        return b.tgl_pengajuan.localeCompare(a.tgl_pengajuan) || b.id_surat - a.id_surat;
      });
  }

  function getLetterById(idSurat, requestingUserIdOrNull) {
    const numId = parseStrictPositiveInt(idSurat);
    if (!numId) {
      return { status: "not_found", letter: null };
    }
    const state = loadState();
    const letter = state.surat_ormawa.find(function (s) {
      return s.id_surat === numId;
    });
    if (!letter) {
      return { status: "not_found", letter: null };
    }
    if (typeof requestingUserIdOrNull === "number" && letter.id_user !== requestingUserIdOrNull) {
      return { status: "forbidden", letter: null };
    }
    return { status: "ok", letter: enrichLetter(letter) };
  }

  function getTrackingHistory(idSurat) {
    const numId = parseInt(idSurat, 10);
    const state = loadState();
    return state.tracking_surat
      .filter(function (t) {
        return t.id_surat === numId;
      })
      .sort(function (a, b) {
        return a.waktu_update.localeCompare(b.waktu_update) || a.id_tracking - b.id_tracking;
      })
      .map(function (entry) {
        return Object.assign({}, entry, {
          actor_label: getUserDisplayName(entry.id_aktor)
        });
      });
  }

  function getLatestRevisionNote(idSurat) {
    const history = getTrackingHistory(idSurat);
    for (let i = history.length - 1; i >= 0; i--) {
      if (history[i].status_tahapan === "Perlu Revisi" && history[i].catatan_revisi) {
        return history[i];
      }
    }
    return null;
  }

  function getDocumentVersions(letter, trackingList) {
    if (!letter) return [];
    const state = loadState();
    const origMeta = state.documents_meta && state.documents_meta[letter.file_surat_pdf];
    const versions = [
      {
        version: 1,
        docType: "original",
        label: "Dokumen Pengajuan Awal (Versi 1)",
        fileRef: letter.file_surat_pdf,
        fileName: (origMeta && origMeta.filename) || letter.file_nama_asli || "dokumen-awal-v1.pdf",
        uploadedAt: letter.tgl_pengajuan
      }
    ];
    (trackingList || []).forEach(function (tr) {
      if (tr.file_revisi_pdf && tr.versi > 1) {
        const revMeta = state.documents_meta && state.documents_meta[tr.file_revisi_pdf];
        versions.push({
          version: tr.versi,
          docType: "revision",
          label: "Dokumen Revisi (Versi " + tr.versi + ")",
          fileRef: tr.file_revisi_pdf,
          fileName: (revMeta && revMeta.filename) || tr.file_revisi_pdf.split("/").pop(),
          uploadedAt: tr.waktu_update
        });
      }
    });
    return versions;
  }

  function getDashboardStatistics(idUserOrNull) {
    const letters = typeof idUserOrNull === "number" ? getLettersByUser(idUserOrNull) : getAllLetters();
    const state = loadState();
    return {
      total: letters.length,
      terkirim: letters.filter(function (l) { return l.status_terkini === "Terkirim"; }).length,
      dalamPeninjauan: letters.filter(function (l) { return l.status_terkini === "Dalam Peninjauan"; }).length,
      perluRevisi: letters.filter(function (l) { return l.status_terkini === "Perlu Revisi"; }).length,
      disetujui: letters.filter(function (l) { return l.status_terkini === "Disetujui"; }).length,
      activeOrmawaAccounts: state.users.filter(function (u) { return u.id_role === 2 && u.is_active; }).length,
      publishedTemplates: state.informasi_ruangan.filter(function (t) { return t.is_published !== false; }).length
    };
  }

  function getApprovedDocument(idSurat, requestingUserIdOrNull) {
    const res = getLetterById(idSurat, requestingUserIdOrNull);
    if (res.status !== "ok" || !res.letter) return null;
    if (res.letter.status_terkini !== "Disetujui" || !res.letter.file_tervalidasi_pdf) {
      return null;
    }
    return {
      id_surat: res.letter.id_surat,
      nomor_surat: res.letter.nomor_surat,
      file_path: res.letter.file_tervalidasi_pdf,
      approved_at: res.letter.approved_at,
      approved_by_label: getUserDisplayName(res.letter.approved_by)
    };
  }

  function validatePdfFile(file) {
    if (BEM_PORTAL.PDF_TOOLS) {
      return BEM_PORTAL.PDF_TOOLS.validatePdfFile(file);
    }
    return Promise.reject(new Error("Utilitas validasi PDF belum dimuat."));
  }

  function createLetter(payload, fileObj) {
    const currentUser = getCurrentDemoUser();
    if (!currentUser || !isOrmawaRoleName(currentUser.nama_role)) {
      return Promise.reject(new Error("Sesi Pengurus Ormawa tidak aktif atau akun dinonaktifkan."));
    }

    const nomor = String((payload && payload.nomor_surat) || "").trim();
    const jenis = String((payload && payload.jenis_surat) || "").trim();
    const perihal = String((payload && payload.perihal) || "").trim();

    if (!nomor || !jenis || !perihal) {
      return Promise.reject(new Error("Nomor surat, jenis surat, dan perihal wajib diisi."));
    }
    const allowedCats = (BEM_PORTAL.ORMAWA_DATA && BEM_PORTAL.ORMAWA_DATA.JENIS_SURAT_ALLOWED) || [];
    if (allowedCats.indexOf(jenis) === -1) {
      return Promise.reject(new Error("Jenis surat tidak termasuk kategori resmi yang didukung."));
    }

    return validatePdfFile(fileObj).then(function (fileCheck) {
      if (!fileCheck.valid) {
        throw new Error(fileCheck.error);
      }

      const state = loadState();
      const nextSuratId =
        state.surat_ormawa.reduce(function (max, item) {
          return item.id_surat > max ? item.id_surat : max;
        }, 0) + 1;

      const timestamp = nowJakartaIso();
      const blobStorageKey = "local-idb://surat-" + nextSuratId + "-v1";

      return saveDocumentBlob(blobStorageKey, fileObj, {
        id_surat: nextSuratId,
        version: 1,
        doc_type: "original",
        filename: fileCheck.fileName,
        mime_type: fileObj.type || "application/pdf",
        size_bytes: fileCheck.fileSize,
        uploaded_at: timestamp
      }).then(function (savedOk) {
        if (!savedOk) {
          throw new Error("Gagal menyimpan berkas PDF ke penyimpanan lokal peramban (IndexedDB).");
        }

        // Re-read fresh state after IndexedDB write so documents_meta and concurrent changes are never overwritten
        const freshState = loadState();
        const finalSuratId = freshState.surat_ormawa.some(function (s) { return s.id_surat === nextSuratId; })
          ? freshState.surat_ormawa.reduce(function (max, item) {
              return item.id_surat > max ? item.id_surat : max;
            }, 0) + 1
          : nextSuratId;
        const nextTrackingId =
          freshState.tracking_surat.reduce(function (max, item) {
            return item.id_tracking > max ? item.id_tracking : max;
          }, 0) + 1;

        const newLetter = {
          id_surat: finalSuratId,
          id_user: currentUser.id_user,
          nomor_surat: nomor,
          jenis_surat: jenis,
          perihal: perihal,
          file_surat_pdf: blobStorageKey,
          status_terkini: "Terkirim",
          tgl_pengajuan: timestamp,
          file_tervalidasi_pdf: null,
          current_version: 1,
          approved_at: null,
          approved_by: null,
          file_nama_asli: fileCheck.fileName,
          file_ukuran_bytes: fileCheck.fileSize
        };

        const initialTracking = {
          id_tracking: nextTrackingId,
          id_surat: finalSuratId,
          status_tahapan: "Terkirim",
          catatan_revisi: null,
          file_revisi_pdf: null,
          waktu_update: timestamp,
          id_aktor: currentUser.id_user,
          versi: 1,
          aksi: "Pengajuan surat baru dikirim oleh pengurus Ormawa"
        };

        freshState.surat_ormawa.push(newLetter);
        freshState.tracking_surat.push(initialTracking);
        saveState(freshState);
        return enrichLetter(newLetter);
      });
    });
  }

  function submitRevision(idSurat, fileObj) {
    const currentUser = getCurrentDemoUser();
    if (!currentUser || !isOrmawaRoleName(currentUser.nama_role)) {
      return Promise.reject(new Error("Sesi Pengurus Ormawa tidak aktif atau akun dinonaktifkan."));
    }

    const state = loadState();
    const numId = parseInt(idSurat, 10);
    const letter = state.surat_ormawa.find(function (s) {
      return s.id_surat === numId;
    });

    if (!letter) return Promise.reject(new Error("Data surat tidak ditemukan."));
    if (letter.id_user !== currentUser.id_user) {
      return Promise.reject(new Error("Anda tidak berwenang merevisi surat milik organisasi lain."));
    }
    if (letter.status_terkini !== "Perlu Revisi") {
      return Promise.reject(new Error("Unggah revisi hanya diperbolehkan ketika status surat adalah Perlu Revisi."));
    }

    return validatePdfFile(fileObj).then(function (fileCheck) {
      if (!fileCheck.valid) throw new Error(fileCheck.error);

      const nextVersion = (letter.current_version || 1) + 1;
      const timestamp = nowJakartaIso();
      const blobStorageKey = "local-idb://surat-" + letter.id_surat + "-v" + nextVersion;

      return saveDocumentBlob(blobStorageKey, fileObj, {
        id_surat: letter.id_surat,
        version: nextVersion,
        doc_type: "revision",
        filename: fileCheck.fileName,
        mime_type: fileObj.type || "application/pdf",
        size_bytes: fileCheck.fileSize,
        uploaded_at: timestamp
      }).then(function (savedOk) {
        if (!savedOk) {
          throw new Error("Gagal menyimpan berkas revisi PDF ke penyimpanan lokal peramban.");
        }

        const freshState = loadState();
        const freshLetter = freshState.surat_ormawa.find(function (s) {
          return s.id_surat === numId;
        });
        if (!freshLetter || freshLetter.status_terkini !== "Perlu Revisi") {
          throw new Error("Status surat telah berubah sebelum revisi disimpan.");
        }

        const nextTrackingId =
          freshState.tracking_surat.reduce(function (max, item) {
            return item.id_tracking > max ? item.id_tracking : max;
          }, 0) + 1;

        freshLetter.current_version = nextVersion;
        freshLetter.status_terkini = "Terkirim";

        freshState.tracking_surat.push({
          id_tracking: nextTrackingId,
          id_surat: freshLetter.id_surat,
          status_tahapan: "Terkirim",
          catatan_revisi: null,
          file_revisi_pdf: blobStorageKey,
          waktu_update: timestamp,
          id_aktor: currentUser.id_user,
          versi: nextVersion,
          aksi: "Ormawa mengunggah dokumen perbaikan versi " + nextVersion + " (" + fileCheck.fileName + ")"
        });

        saveState(freshState);
        return enrichLetter(freshLetter);
      });
    });
  }

  // =========================================================================
  // Admin BEM Workflow Actions (Strict State Machine)
  // =========================================================================
  function startReview(idSurat, expectedVersion) {
    const adminUser = getCurrentDemoUser();
    if (!adminUser || !isAdminRoleName(adminUser.nama_role)) {
      return { ok: false, message: "Aksi ditolak. Hanya Admin BEM aktif yang dapat memulai peninjauan." };
    }

    const state = loadState();
    const numId = parseInt(idSurat, 10);
    const letter = state.surat_ormawa.find(function (s) {
      return s.id_surat === numId;
    });

    if (!letter) return { ok: false, message: "Data surat tidak ditemukan." };
    if (typeof expectedVersion === "number" && letter.current_version !== expectedVersion) {
      return { ok: false, message: "Versi dokumen telah berubah. Muat ulang halaman sebelum meninjau." };
    }
    if (letter.status_terkini !== "Terkirim") {
      return {
        ok: false,
        message: "Transisi ditolak: Peninjauan hanya dapat dimulai dari status Terkirim (status saat ini: " + letter.status_terkini + ")."
      };
    }

    const timestamp = nowJakartaIso();
    const nextTrackingId =
      state.tracking_surat.reduce(function (max, item) {
        return item.id_tracking > max ? item.id_tracking : max;
      }, 0) + 1;

    letter.status_terkini = "Dalam Peninjauan";
    state.tracking_surat.push({
      id_tracking: nextTrackingId,
      id_surat: letter.id_surat,
      status_tahapan: "Dalam Peninjauan",
      catatan_revisi: null,
      file_revisi_pdf: null,
      waktu_update: timestamp,
      id_aktor: adminUser.id_user,
      versi: letter.current_version || 1,
      aksi: "Admin BEM memulai peninjauan dokumen versi " + (letter.current_version || 1)
    });

    saveState(state);
    return { ok: true, letter: enrichLetter(letter) };
  }

  function requestRevision(idSurat, catatanRevisi, expectedVersion) {
    const adminUser = getCurrentDemoUser();
    if (!adminUser || !isAdminRoleName(adminUser.nama_role)) {
      return { ok: false, message: "Aksi ditolak. Hanya Admin BEM aktif yang dapat meminta revisi." };
    }

    const note = String(catatanRevisi || "").trim();
    if (note.length < 5) {
      return { ok: false, message: "Catatan revisi wajib diisi (minimal 5 karakter) sebelum mengirim permintaan revisi." };
    }

    const state = loadState();
    const numId = parseInt(idSurat, 10);
    const letter = state.surat_ormawa.find(function (s) {
      return s.id_surat === numId;
    });

    if (!letter) return { ok: false, message: "Data surat tidak ditemukan." };
    if (typeof expectedVersion === "number" && letter.current_version !== expectedVersion) {
      return { ok: false, message: "Versi dokumen berubah. Muat ulang halaman untuk meninjau versi terbaru." };
    }
    if (letter.status_terkini !== "Dalam Peninjauan") {
      return {
        ok: false,
        message: "Transisi ditolak: Permintaan revisi hanya diizinkan saat status Dalam Peninjauan (status saat ini: " + letter.status_terkini + ")."
      };
    }

    const timestamp = nowJakartaIso();
    const nextTrackingId =
      state.tracking_surat.reduce(function (max, item) {
        return item.id_tracking > max ? item.id_tracking : max;
      }, 0) + 1;

    letter.status_terkini = "Perlu Revisi";
    state.tracking_surat.push({
      id_tracking: nextTrackingId,
      id_surat: letter.id_surat,
      status_tahapan: "Perlu Revisi",
      catatan_revisi: note,
      file_revisi_pdf: null,
      waktu_update: timestamp,
      id_aktor: adminUser.id_user,
      versi: letter.current_version || 1,
      aksi: "Admin BEM meminta revisi pada dokumen versi " + (letter.current_version || 1)
    });

    saveState(state);
    return { ok: true, letter: enrichLetter(letter) };
  }

  function approveLetter(idSurat, expectedVersion) {
    const adminUser = getCurrentDemoUser();
    if (!adminUser || !isAdminRoleName(adminUser.nama_role)) {
      return Promise.reject(new Error("Aksi ditolak. Hanya Admin BEM aktif yang berwenang menyetujui surat."));
    }
    if (!BEM_PORTAL.PDF_TOOLS) {
      return Promise.reject(new Error("Generator PDF validasi tidak tersedia. Status tetap Dalam Peninjauan."));
    }

    const state = loadState();
    const numId = parseInt(idSurat, 10);
    const letter = state.surat_ormawa.find(function (s) {
      return s.id_surat === numId;
    });

    if (!letter) return Promise.reject(new Error("Data surat tidak ditemukan."));
    if (typeof expectedVersion === "number" && letter.current_version !== expectedVersion) {
      return Promise.reject(new Error("Versi dokumen telah berubah (stale version). Muat ulang halaman untuk memeriksa versi terbaru."));
    }
    if (letter.status_terkini === "Disetujui") {
      return Promise.reject(new Error("Surat ini sudah disetujui sebelumnya."));
    }
    if (letter.status_terkini !== "Dalam Peninjauan") {
      return Promise.reject(
        new Error("Transisi ditolak: Persetujuan hanya diizinkan dari status Dalam Peninjauan (status saat ini: " + letter.status_terkini + ").")
      );
    }

    const history = getTrackingHistory(letter.id_surat);
    const versions = getDocumentVersions(letter, history);
    const latestVer = versions[versions.length - 1];
    if (!latestVer || !latestVer.fileRef) {
      return Promise.reject(new Error("Dokumen versi terakhir tidak ditemukan. Status tetap Dalam Peninjauan."));
    }

    const enriched = enrichLetter(letter);
    const timestamp = nowJakartaIso();
    const approvedDocKey = "local-idb://surat-" + letter.id_surat + "-approved-v" + (letter.current_version || 1);

    // Resolve source bytes if available (IndexedDB or HTTP fetch), fail cleanly if local-idb Blob is missing
    let sourceBufferPromise;
    if (latestVer.fileRef.indexOf("local-idb://") === 0) {
      sourceBufferPromise = getDocumentBlob(latestVer.fileRef).then(function (blob) {
        if (!blob) {
          throw new Error(
            "Berkas PDF versi terakhir (" +
            latestVer.fileName +
            ") tidak tersedia di IndexedDB. Persetujuan dibatalkan agar tidak menyetujui berkas kosong."
          );
        }
        return BEM_PORTAL.PDF_TOOLS.readFileArrayBuffer(blob);
      });
    } else if (global.location && global.location.protocol && global.location.protocol.indexOf("http") === 0) {
      sourceBufferPromise = global
        .fetch("../" + latestVer.fileRef)
        .then(function (resp) {
          return resp.ok ? resp.arrayBuffer() : null;
        })
        .catch(function () {
          return null;
        });
    } else {
      // file:// protocol restricts fetch() on sibling PDF paths; derive directly from verified fixture record
      sourceBufferPromise = Promise.resolve(null);
    }

    return sourceBufferPromise.then(function (sourceBuffer) {
      return BEM_PORTAL.PDF_TOOLS.generateApprovalPdf({
        letter: enriched,
        orgName: enriched.asal_organisasi,
        adminName: adminUser.nama_lengkap,
        approvedAtText: formatDateTimeWIB(timestamp),
        sourceBuffer: sourceBuffer,
        sourceFileName: latestVer.fileName
      }).then(function (genRes) {
        if (!genRes || !genRes.ok || !(genRes.blob instanceof Blob)) {
          throw new Error((genRes && genRes.error) || "Gagal menghasilkan PDF tervalidasi internal.");
        }

        return saveDocumentBlob(approvedDocKey, genRes.blob, {
          id_surat: letter.id_surat,
          version: letter.current_version || 1,
          doc_type: "approved",
          filename: "surat-tervalidasi-" + letter.id_surat + "-v" + (letter.current_version || 1) + ".pdf",
          mime_type: "application/pdf",
          size_bytes: genRes.blob.size,
          uploaded_at: timestamp,
          generation_mode: genRes.mode,
          source_digest: genRes.digest || null
        }).then(function (savedOk) {
          if (!savedOk) {
            throw new Error(
              "Gagal menyimpan PDF tervalidasi ke penyimpanan IndexedDB. Status surat tetap Dalam Peninjauan."
            );
          }

          // Re-read state right before committing approval to prevent stale concurrent overwrites
          const freshState = loadState();
          const freshLetter = freshState.surat_ormawa.find(function (s) {
            return s.id_surat === numId;
          });
          if (!freshLetter || freshLetter.status_terkini !== "Dalam Peninjauan" || freshLetter.current_version !== letter.current_version) {
            throw new Error("Status atau versi surat berubah selama proses persetujuan.");
          }

          const nextTrackingId =
            freshState.tracking_surat.reduce(function (max, item) {
              return item.id_tracking > max ? item.id_tracking : max;
            }, 0) + 1;

          freshLetter.status_terkini = "Disetujui";
          freshLetter.approved_at = timestamp;
          freshLetter.approved_by = adminUser.id_user;
          freshLetter.file_tervalidasi_pdf = approvedDocKey;

          freshState.tracking_surat.push({
            id_tracking: nextTrackingId,
            id_surat: freshLetter.id_surat,
            status_tahapan: "Disetujui",
            catatan_revisi: null,
            file_revisi_pdf: null,
            waktu_update: timestamp,
            id_aktor: adminUser.id_user,
            versi: freshLetter.current_version || 1,
            aksi: "Admin BEM menyetujui versi " + (freshLetter.current_version || 1) + " dan menerbitkan salinan PDF tervalidasi internal"
          });

          saveState(freshState);
          return {
            ok: true,
            letter: enrichLetter(freshLetter),
            generationMode: genRes.mode
          };
        });
      });
    });
  }

  // =========================================================================
  // Ormawa Account Management (KF-02 — Admin Only)
  // =========================================================================
  function createOrmawaAccount(payload) {
    const adminUser = getCurrentDemoUser();
    if (!adminUser || !isAdminRoleName(adminUser.nama_role)) {
      return { ok: false, message: "Hanya Admin BEM yang dapat membuat akun Ormawa." };
    }

    const nama = String((payload && payload.nama_lengkap) || "").trim();
    const org = String((payload && payload.asal_organisasi) || "").trim();
    const email = String((payload && payload.email) || "").trim().toLowerCase();

    if (nama.length < 3) return { ok: false, message: "Nama lengkap penanggung jawab minimal 3 karakter." };
    if (org.length < 3) return { ok: false, message: "Nama organisasi mahasiswa minimal 3 karakter." };
    if (!email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
      return { ok: false, message: "Format email akun tidak valid." };
    }

    const state = loadState();
    const emailExists = state.users.some(function (u) {
      return String(u.email || "").trim().toLowerCase() === email;
    });
    if (emailExists) {
      return { ok: false, message: "Email sudah terdaftar pada akun lain. Gunakan email unik." };
    }

    const orgExists = state.users.some(function (u) {
      return u.id_role === 2 && String(u.asal_organisasi || "").trim().toLowerCase() === org.toLowerCase();
    });
    if (orgExists) {
      return { ok: false, message: "Organisasi ini sudah memiliki akun pada MVP (aturan 1 akun per organisasi)." };
    }

    const nextId =
      state.users.reduce(function (max, u) {
        return u.id_user > max ? u.id_user : max;
      }, 0) + 1;

    // Role strictly locked to pengurus_ormawa (id_role: 2)
    const newAccount = {
      id_user: nextId,
      id_role: 2,
      nama_lengkap: nama,
      asal_organisasi: org,
      email: email,
      is_active: true
    };
    state.users.push(newAccount);
    saveState(state);

    return { ok: true, account: getUserById(nextId), demoPasscode: DEMO_SYNTHETIC_PASSCODE };
  }

  function updateOrmawaAccount(idUser, payload) {
    const adminUser = getCurrentDemoUser();
    if (!adminUser || !isAdminRoleName(adminUser.nama_role)) {
      return { ok: false, message: "Hanya Admin BEM yang dapat mengubah akun Ormawa." };
    }

    const state = loadState();
    const target = state.users.find(function (u) {
      return u.id_user === idUser;
    });
    if (!target || target.id_role !== 2) {
      return { ok: false, message: "Akun Ormawa tidak ditemukan atau tidak dapat dimodifikasi melalui modul ini." };
    }

    const nama = String((payload && payload.nama_lengkap) || "").trim();
    const org = String((payload && payload.asal_organisasi) || "").trim();
    const email = String((payload && payload.email) || "").trim().toLowerCase();

    if (nama.length < 3) return { ok: false, message: "Nama lengkap minimal 3 karakter." };
    if (org.length < 3) return { ok: false, message: "Asal organisasi minimal 3 karakter." };
    if (!email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
      return { ok: false, message: "Format email tidak valid." };
    }

    const duplicateEmail = state.users.some(function (u) {
      return u.id_user !== idUser && String(u.email || "").trim().toLowerCase() === email;
    });
    if (duplicateEmail) {
      return { ok: false, message: "Email sudah digunakan oleh akun lain." };
    }

    const hasLetters = state.surat_ormawa.some(function (s) {
      return s.id_user === idUser;
    });
    if (hasLetters && org !== target.asal_organisasi) {
      return {
        ok: false,
        message: "Asal organisasi tidak dapat diubah karena akun ini sudah memiliki riwayat E-Surat (menjaga keutuhan arsip historis)."
      };
    }

    target.nama_lengkap = nama;
    target.email = email;
    if (!hasLetters) {
      target.asal_organisasi = org;
    }
    // Never allow role escalation
    target.id_role = 2;

    saveState(state);
    return { ok: true, account: getUserById(idUser) };
  }

  function setAccountActiveStatus(idUser, isActive) {
    const adminUser = getCurrentDemoUser();
    if (!adminUser || !isAdminRoleName(adminUser.nama_role)) {
      return { ok: false, message: "Hanya Admin BEM yang dapat mengubah status aktivasi akun Ormawa." };
    }

    const state = loadState();
    const target = state.users.find(function (u) {
      return u.id_user === idUser;
    });
    if (!target || target.id_role !== 2) {
      return { ok: false, message: "Akun Ormawa tidak ditemukan." };
    }

    target.is_active = Boolean(isActive);
    saveState(state);
    // Preserve all historical Surat_Ormawa and Tracking_Surat records even when deactivated
    return { ok: true, account: getUserById(idUser) };
  }

  // =========================================================================
  // Content & Template Management (KF-05 & KF-12 — Shared with Public Portal)
  // =========================================================================
  function getCabinetIdentity() {
    const state = loadState();
    return cloneDeep(state.cabinet_identity);
  }

  function updateCabinetIdentity(payload) {
    const adminUser = getCurrentDemoUser();
    if (!adminUser || !isAdminRoleName(adminUser.nama_role)) {
      return { ok: false, message: "Hanya Admin BEM yang dapat mengubah identitas kabinet." };
    }
    const state = loadState();
    state.cabinet_identity = {
      nama_organisasi: String(payload.nama_organisasi || state.cabinet_identity.nama_organisasi).trim(),
      nama_kabinet: String(payload.nama_kabinet || "").trim(),
      periode: String(payload.periode || "").trim(),
      pengenalan: String(payload.pengenalan || "").trim()
    };
    saveState(state);
    return { ok: true, cabinet_identity: cloneDeep(state.cabinet_identity) };
  }

  function getAllContent(kategori) {
    const state = loadState();
    return state.profil_bem
      .filter(function (item) {
        return !kategori || item.kategori_konten === kategori;
      })
      .sort(function (a, b) {
        return (a.urutan || a.id_profil) - (b.urutan || b.id_profil);
      });
  }

  function getPublishedContent(kategori) {
    return getAllContent(kategori).filter(function (item) {
      return item.is_published !== false;
    });
  }

  function createProfilContent(payload) {
    const adminUser = getCurrentDemoUser();
    if (!adminUser || !isAdminRoleName(adminUser.nama_role)) {
      return { ok: false, message: "Hanya Admin BEM yang dapat menambahkan konten portal." };
    }
    const state = loadState();
    const nextId =
      state.profil_bem.reduce(function (max, item) {
        return item.id_profil > max ? item.id_profil : max;
      }, 0) + 1;

    const allowedCats = ["visi_misi", "struktur_kabinet", "kontak", "berita", "agenda"];
    const kategori = String(payload.kategori_konten || "").trim();
    const judul = String(payload.judul || "").trim();
    const isi = String(payload.isi_konten || "").trim();
    if (allowedCats.indexOf(kategori) === -1 || !judul || !isi) {
      return { ok: false, message: "Kategori konten tidak valid atau judul/isi konten masih kosong." };
    }

    const newItem = Object.assign({}, payload, {
      id_profil: nextId,
      id_user: adminUser.id_user,
      kategori_konten: kategori,
      judul: judul,
      isi_konten: isi,
      tanggal_agenda: payload.tanggal_agenda || null,
      lampiran_media: payload.lampiran_media || (kategori === "berita" ? "assets/hero-campus-placeholder.svg" : null),
      is_published: payload.is_published !== false,
      urutan: parseInt(payload.urutan, 10) || nextId
    });

    if (kategori === "berita" && newItem.tgl_publikasi) {
      newItem.tgl_publikasi_display = formatDateShortDisplay(newItem.tgl_publikasi, "WIB");
    }

    state.profil_bem.push(newItem);
    saveState(state);
    return { ok: true, item: cloneDeep(newItem) };
  }

  function updateProfilContent(idProfil, payload) {
    const adminUser = getCurrentDemoUser();
    if (!adminUser || !isAdminRoleName(adminUser.nama_role)) {
      return { ok: false, message: "Hanya Admin BEM yang dapat memperbarui konten portal." };
    }
    const numId = parseInt(idProfil, 10);
    const state = loadState();
    const item = state.profil_bem.find(function (p) {
      return p.id_profil === numId;
    });
    if (!item) return { ok: false, message: "Konten tidak ditemukan." };

    const judul = String((payload && payload.judul) || "").trim();
    const isi = String((payload && payload.isi_konten) || "").trim();
    if (!judul || !isi) return { ok: false, message: "Judul dan isi konten wajib diisi." };

    const lockedKategori = item.kategori_konten;
    const lockedAuthor = item.id_user;
    Object.assign(item, payload, {
      id_profil: numId,
      id_user: lockedAuthor,
      kategori_konten: lockedKategori,
      judul: judul,
      isi_konten: isi
    });

    if (item.kategori_konten === "berita" && item.tgl_publikasi) {
      item.tgl_publikasi_display = formatDateShortDisplay(item.tgl_publikasi, "WIB");
    }

    saveState(state);
    return { ok: true, item: cloneDeep(item) };
  }

  function setProfilPublishStatus(idProfil, isPublished) {
    const adminUser = getCurrentDemoUser();
    if (!adminUser || !isAdminRoleName(adminUser.nama_role)) {
      return { ok: false, message: "Hanya Admin BEM yang dapat mengubah status terbit." };
    }
    const numId = parseInt(idProfil, 10);
    const state = loadState();
    const item = state.profil_bem.find(function (p) {
      return p.id_profil === numId;
    });
    if (!item) return { ok: false, message: "Konten tidak ditemukan." };
    item.is_published = Boolean(isPublished);
    saveState(state);
    return { ok: true, item: cloneDeep(item) };
  }

  function deleteProfilContent(idProfil) {
    const adminUser = getCurrentDemoUser();
    if (!adminUser || !isAdminRoleName(adminUser.nama_role)) {
      return { ok: false, message: "Hanya Admin BEM yang dapat menghapus konten." };
    }
    const numId = parseInt(idProfil, 10);
    const state = loadState();
    const idx = state.profil_bem.findIndex(function (p) {
      return p.id_profil === numId;
    });
    if (idx === -1) return { ok: false, message: "Konten tidak ditemukan." };
    state.profil_bem.splice(idx, 1);
    saveState(state);
    return { ok: true };
  }

  function getAllTemplates() {
    const state = loadState();
    return cloneDeep(state.informasi_ruangan).sort(function (a, b) {
      return a.id_info - b.id_info;
    });
  }

  function getPublishedTemplates() {
    return getAllTemplates().filter(function (t) {
      return t.is_published !== false;
    });
  }

  function saveTemplateWithFiles(existingId, payload, uploadedFile) {
    const adminUser = getCurrentDemoUser();
    if (!adminUser || !isAdminRoleName(adminUser.nama_role)) {
      return Promise.reject(new Error("Hanya Admin BEM yang dapat mengelola template ruangan."));
    }

    const kode = String((payload && payload.kode_fakultas) || "").trim().toUpperCase();
    const nama = String((payload && payload.nama_fakultas) || "").trim();
    const judul = String((payload && payload.judul_template) || "").trim();
    const rules = Array.isArray(payload.ketentuan_umum)
      ? payload.ketentuan_umum.filter(Boolean)
      : String(payload.ketentuan_umum || "")
        .split("\n")
        .map(function (r) {
          return r.trim();
        })
        .filter(Boolean);

    if (!kode || !nama || !judul || rules.length === 0) {
      return Promise.reject(new Error("Kode fakultas, nama fakultas, judul template, dan minimal 1 ketentuan wajib diisi."));
    }

    const validatePromise = uploadedFile
      ? BEM_PORTAL.PDF_TOOLS.validateTemplateFile(uploadedFile)
      : Promise.resolve({ valid: true, skipped: true });

    return validatePromise.then(function (fileCheck) {
      if (!fileCheck.valid) {
        throw new Error(fileCheck.error);
      }

      const state = loadState();
      const timestamp = nowJakartaIso();
      const displayUpdated = formatDateShortDisplay(timestamp.slice(0, 10), "Diperbarui Admin");

      let targetId = existingId ? parseInt(existingId, 10) : null;
      if (!targetId) {
        targetId =
          state.informasi_ruangan.reduce(function (max, t) {
            return t.id_info > max ? t.id_info : max;
          }, 0) + 1;
      }

      const storeBlobPromise = !fileCheck.skipped
        ? (function () {
          const key = "local-idb://template-" + targetId + "-" + fileCheck.format.toLowerCase();
          return saveDocumentBlob(key, uploadedFile, {
            id_info: targetId,
            doc_type: "template_" + fileCheck.format.toLowerCase(),
            filename: fileCheck.fileName,
            mime_type: uploadedFile.type || "",
            size_bytes: fileCheck.fileSize,
            uploaded_at: timestamp
          }).then(function (ok) {
            if (!ok) throw new Error("Gagal menyimpan berkas template ke IndexedDB.");
            return { key: key, format: fileCheck.format, filename: fileCheck.fileName };
          });
        })()
        : Promise.resolve(null);

      return storeBlobPromise.then(function (storedFile) {
        const freshState = loadState();
        let record = freshState.informasi_ruangan.find(function (t) {
          return t.id_info === targetId;
        });

        if (!record) {
          if (!storedFile) {
            throw new Error("Untuk fakultas baru, unggah minimal 1 berkas template (.docx atau .pdf).");
          }
          record = {
            id_info: targetId,
            id_user: adminUser.id_user,
            kode_fakultas: kode,
            nama_fakultas: nama,
            ketentuan_umum: rules,
            judul_template: judul,
            file_template_surat: storedFile.format === "DOCX" ? storedFile.key : null,
            file_template_pdf: storedFile.format === "PDF" ? storedFile.key : null,
            file_nama_asli_docx: storedFile.format === "DOCX" ? storedFile.filename : null,
            file_nama_asli_pdf: storedFile.format === "PDF" ? storedFile.filename : null,
            tgl_diperbarui: timestamp,
            tgl_diperbarui_display: displayUpdated,
            status_dokumen: "Format Rujukan — Belum Disahkan Fakultas",
            ringkasan_isi_surat:
              String(payload.ringkasan_isi_surat || "").trim() ||
              "FORMAT RUJUKAN TEMPLATE — " + nama.toUpperCase() + "\n\n" + judul + "\n\nKetentuan Umum:\n- " + rules.join("\n- "),
            is_published: payload.is_published !== false
          };
          freshState.informasi_ruangan.push(record);
        } else {
          record.kode_fakultas = kode;
          record.nama_fakultas = nama;
          record.ketentuan_umum = rules;
          record.judul_template = judul;
          record.tgl_diperbarui = timestamp;
          record.tgl_diperbarui_display = displayUpdated;
          if (typeof payload.is_published === "boolean") {
            record.is_published = payload.is_published;
          }
          if (payload.ringkasan_isi_surat) {
            record.ringkasan_isi_surat = String(payload.ringkasan_isi_surat).trim();
          }
          if (storedFile) {
            if (storedFile.format === "DOCX") {
              record.file_template_surat = storedFile.key;
              record.file_nama_asli_docx = storedFile.filename;
            } else {
              record.file_template_pdf = storedFile.key;
              record.file_nama_asli_pdf = storedFile.filename;
            }
          }
        }

        saveState(freshState);
        return cloneDeep(record);
      });
    });
  }

  function setTemplatePublishStatus(idInfo, isPublished) {
    const adminUser = getCurrentDemoUser();
    if (!adminUser || !isAdminRoleName(adminUser.nama_role)) {
      return { ok: false, message: "Hanya Admin BEM yang dapat mengubah status publikasi template." };
    }
    const numId = parseInt(idInfo, 10);
    const state = loadState();
    const record = state.informasi_ruangan.find(function (t) {
      return t.id_info === numId;
    });
    if (!record) return { ok: false, message: "Data template tidak ditemukan." };
    record.is_published = Boolean(isPublished);
    record.tgl_diperbarui = nowJakartaIso();
    saveState(state);
    return { ok: true, item: cloneDeep(record) };
  }

  function deleteTemplateInfo(idInfo) {
    const adminUser = getCurrentDemoUser();
    if (!adminUser || !isAdminRoleName(adminUser.nama_role)) {
      return { ok: false, message: "Hanya Admin BEM yang dapat menghapus data template." };
    }
    const numId = parseInt(idInfo, 10);
    const state = loadState();
    const idx = state.informasi_ruangan.findIndex(function (t) {
      return t.id_info === numId;
    });
    if (idx === -1) return { ok: false, message: "Data template tidak ditemukan." };
    // Removes from active shared dataset only; physical packaged source files remain intact on disk
    state.informasi_ruangan.splice(idx, 1);
    saveState(state);
    return { ok: true };
  }

  function updateDemoProfile(idUser, updates) {
    const currentUser = getCurrentDemoUser();
    if (!currentUser || currentUser.id_user !== idUser) {
      return { ok: false, message: "Sesi pengguna tidak valid atau tidak berwenang." };
    }
    const state = loadState();
    const user = state.users.find(function (u) {
      return u.id_user === idUser;
    });
    if (!user) return { ok: false, message: "Data akun tidak ditemukan." };

    const cleanName = String((updates && updates.nama_lengkap) || "").trim();
    if (cleanName.length < 3) {
      return { ok: false, message: "Nama lengkap minimal 3 karakter." };
    }

    // Only personal display name may be updated; id_user, id_role, asal_organisasi, email, is_active stay locked
    user.nama_lengkap = cleanName;
    saveState(state);
    return { ok: true, user: getCurrentDemoUser() };
  }

  // =========================================================================
  // Notification System Derived from Tracking_Surat + Per-Account Receipts
  // =========================================================================
  function collectEligibleNotificationEvents(user, state) {
    if (!user || !user.is_active || !state) return [];
    const isAdmin = isAdminRoleName(user.nama_role);
    const isOrmawa = isOrmawaRoleName(user.nama_role);
    if (!isAdmin && !isOrmawa) return [];

    const lettersById = {};
    (state.surat_ormawa || []).forEach(function (l) {
      lettersById[l.id_surat] = l;
    });

    const usersById = {};
    (state.users || []).forEach(function (u) {
      usersById[u.id_user] = u;
    });

    const readsForUser = (state.notification_reads && state.notification_reads[String(user.id_user)]) || {};
    const events = [];

    (state.tracking_surat || []).forEach(function (tr) {
      const letter = lettersById[tr.id_surat];
      if (!letter) return;
      const actor = usersById[tr.id_aktor];
      const owner = usersById[letter.id_user];

      if (isAdmin) {
        const actorIsAdmin = actor ? actor.id_role === 1 : false;
        if (tr.status_tahapan !== "Terkirim" || actorIsAdmin || tr.id_aktor === user.id_user) return;
        const isRevisionUpload = (tr.versi && tr.versi > 1) || Boolean(tr.file_revisi_pdf);
        events.push({
          id_tracking: tr.id_tracking,
          id_surat: letter.id_surat,
          nomor_surat: letter.nomor_surat,
          perihal: letter.perihal,
          jenis_surat: letter.jenis_surat,
          status_tahapan: tr.status_tahapan,
          versi: tr.versi || 1,
          waktu_update: tr.waktu_update,
          org_label: owner ? owner.asal_organisasi || owner.nama_lengkap : "-",
          event_title: isRevisionUpload
            ? "Revisi Diunggah (v" + (tr.versi || 2) + ")"
            : "Pengajuan Surat Baru",
          event_desc: tr.aksi || (isRevisionUpload ? "Dokumen revisi dikirim ulang" : "Pengajuan surat baru dikirim"),
          detail_url: "detail-surat.html?id=" + encodeURIComponent(letter.id_surat),
          is_read: Boolean(readsForUser[String(tr.id_tracking)])
        });
      } else if (isOrmawa) {
        if (letter.id_user !== user.id_user) return;
        if (
          tr.status_tahapan !== "Dalam Peninjauan" &&
          tr.status_tahapan !== "Perlu Revisi" &&
          tr.status_tahapan !== "Disetujui"
        ) {
          return;
        }
        if (tr.id_aktor === user.id_user) return;

        let eventTitle = "Pembaruan Status Surat";
        if (tr.status_tahapan === "Dalam Peninjauan") eventTitle = "Surat Mulai Ditinjau";
        if (tr.status_tahapan === "Perlu Revisi") eventTitle = "Permintaan Revisi";
        if (tr.status_tahapan === "Disetujui") eventTitle = "Surat Disetujui";

        events.push({
          id_tracking: tr.id_tracking,
          id_surat: letter.id_surat,
          nomor_surat: letter.nomor_surat,
          perihal: letter.perihal,
          jenis_surat: letter.jenis_surat,
          status_tahapan: tr.status_tahapan,
          versi: tr.versi || 1,
          waktu_update: tr.waktu_update,
          org_label: letter.jenis_surat,
          event_title: eventTitle,
          event_desc:
            tr.status_tahapan === "Perlu Revisi" && tr.catatan_revisi
              ? "Catatan: " + tr.catatan_revisi
              : tr.aksi || "Status berubah menjadi " + tr.status_tahapan,
          detail_url: "detail-surat.html?id=" + encodeURIComponent(letter.id_surat),
          is_read: Boolean(readsForUser[String(tr.id_tracking)])
        });
      }
    });

    events.sort(function (a, b) {
      return String(b.waktu_update || "").localeCompare(String(a.waktu_update || "")) || b.id_tracking - a.id_tracking;
    });

    return events;
  }

  function getNotificationsForCurrentUser(limit) {
    const user = getCurrentDemoUser();
    if (!user) {
      return { ok: false, reason: "unauthenticated", items: [], unreadCount: 0, totalCount: 0, eligibleIds: [] };
    }
    if (!isAdminRoleName(user.nama_role) && !isOrmawaRoleName(user.nama_role)) {
      return { ok: false, reason: "forbidden", items: [], unreadCount: 0, totalCount: 0, eligibleIds: [] };
    }

    const state = loadState();
    const allEvents = collectEligibleNotificationEvents(user, state);
    const unreadCount = allEvents.filter(function (ev) {
      return !ev.is_read;
    }).length;
    const cap = typeof limit === "number" && limit > 0 ? limit : allEvents.length;

    return {
      ok: true,
      userId: user.id_user,
      role: user.nama_role,
      items: allEvents.slice(0, cap),
      totalCount: allEvents.length,
      unreadCount: unreadCount,
      hasMore: allEvents.length > cap,
      eligibleIds: allEvents.map(function (ev) { return ev.id_tracking; })
    };
  }

  function markNotificationRead(idTracking) {
    const user = getCurrentDemoUser();
    if (!user || (!isAdminRoleName(user.nama_role) && !isOrmawaRoleName(user.nama_role))) {
      return { ok: false, message: "Sesi aktif tidak valid untuk menandai notifikasi." };
    }
    const numId = parseStrictPositiveInt(idTracking);
    if (!numId) {
      return { ok: false, message: "Identitas notifikasi tidak valid." };
    }

    const state = loadState();
    const eligible = collectEligibleNotificationEvents(user, state);
    const targetEvent = eligible.find(function (ev) {
      return ev.id_tracking === numId;
    });
    if (!targetEvent) {
      return { ok: false, message: "Notifikasi tidak tersedia atau tidak berada dalam wewenang akun ini." };
    }

    state.notification_reads = state.notification_reads || {};
    const userKey = String(user.id_user);
    state.notification_reads[userKey] = state.notification_reads[userKey] || {};
    if (!state.notification_reads[userKey][String(numId)]) {
      state.notification_reads[userKey][String(numId)] = nowJakartaIso();
    }

    const saved = saveState(state);
    if (!saved.ok) {
      return { ok: false, message: saved.error };
    }
    return {
      ok: true,
      detailUrl: targetEvent.detail_url,
      idSurat: targetEvent.id_surat
    };
  }

  function markAllNotificationsRead(eligibleIdsSnapshot) {
    const user = getCurrentDemoUser();
    if (!user || (!isAdminRoleName(user.nama_role) && !isOrmawaRoleName(user.nama_role))) {
      return { ok: false, message: "Sesi aktif tidak valid untuk menandai notifikasi." };
    }

    const state = loadState();
    const eligible = collectEligibleNotificationEvents(user, state);
    const eligibleIdSet = {};
    eligible.forEach(function (ev) {
      eligibleIdSet[ev.id_tracking] = true;
    });

    const idsToMark = Array.isArray(eligibleIdsSnapshot)
      ? eligibleIdsSnapshot.filter(function (id) { return Boolean(eligibleIdSet[id]); })
      : eligible.map(function (ev) { return ev.id_tracking; });

    state.notification_reads = state.notification_reads || {};
    const userKey = String(user.id_user);
    state.notification_reads[userKey] = state.notification_reads[userKey] || {};
    const ts = nowJakartaIso();

    idsToMark.forEach(function (id) {
      const k = String(id);
      if (!state.notification_reads[userKey][k]) {
        state.notification_reads[userKey][k] = ts;
      }
    });

    const saved = saveState(state);
    if (!saved.ok) {
      return { ok: false, message: saved.error };
    }
    return { ok: true, markedCount: idsToMark.length };
  }

  function resetDemoData() {
    const fresh = buildInitialState();
    saveState(fresh);
    try {
      global.localStorage.removeItem(LEGACY_STATE_KEY_V1);
    } catch (_err) {
      // Ignore
    }
    return clearAllDocumentBlobs().then(function () {
      return fresh;
    });
  }

  const SHARED_SERVICE = {
    STATE_KEY_V3: STATE_KEY_V3,
    SESSION_KEY: SESSION_KEY,
    DEMO_SYNTHETIC_PASSCODE: DEMO_SYNTHETIC_PASSCODE,
    MAX_PDF_BYTES: BEM_PORTAL.PDF_TOOLS ? BEM_PORTAL.PDF_TOOLS.MAX_UPLOAD_BYTES : 10 * 1024 * 1024,
    nowJakartaIso: nowJakartaIso,
    formatDateTimeWIB: formatDateTimeWIB,
    formatBytes: BEM_PORTAL.PDF_TOOLS ? BEM_PORTAL.PDF_TOOLS.formatBytes : function (b) { return b + " B"; },
    loginDemo: loginDemo,
    logoutDemo: logoutDemo,
    getCurrentDemoUser: getCurrentDemoUser,
    getUserById: getUserById,
    getAllUsers: getAllUsers,
    getOrmawaAccounts: getOrmawaAccounts,
    requireOrmawaSession: requireOrmawaSession,
    requireAdminSession: requireAdminSession,
    getLettersByUser: getLettersByUser,
    getAllLetters: getAllLetters,
    getLetterById: getLetterById,
    getTrackingHistory: getTrackingHistory,
    getLatestRevisionNote: getLatestRevisionNote,
    getDocumentVersions: getDocumentVersions,
    getDashboardStatistics: getDashboardStatistics,
    getApprovedDocument: getApprovedDocument,
    validatePdfFile: validatePdfFile,
    createLetter: createLetter,
    submitRevision: submitRevision,
    startReview: startReview,
    requestRevision: requestRevision,
    approveLetter: approveLetter,
    createOrmawaAccount: createOrmawaAccount,
    updateOrmawaAccount: updateOrmawaAccount,
    setAccountActiveStatus: setAccountActiveStatus,
    getCabinetIdentity: getCabinetIdentity,
    updateCabinetIdentity: updateCabinetIdentity,
    getAllContent: getAllContent,
    getPublishedContent: getPublishedContent,
    createProfilContent: createProfilContent,
    updateProfilContent: updateProfilContent,
    setProfilPublishStatus: setProfilPublishStatus,
    deleteProfilContent: deleteProfilContent,
    getAllTemplates: getAllTemplates,
    getPublishedTemplates: getPublishedTemplates,
    saveTemplateWithFiles: saveTemplateWithFiles,
    setTemplatePublishStatus: setTemplatePublishStatus,
    deleteTemplateInfo: deleteTemplateInfo,
    updateDemoProfile: updateDemoProfile,
    getLocalPdfBlobUrl: getLocalPdfBlobUrl,
    getDocumentBlob: getDocumentBlob,
    checkDocumentAvailable: checkDocumentAvailable,
    isAdminRoleName: isAdminRoleName,
    isOrmawaRoleName: isOrmawaRoleName,
    canonicalizeRoleName: canonicalizeRoleName,
    getNotificationsForCurrentUser: getNotificationsForCurrentUser,
    markNotificationRead: markNotificationRead,
    markAllNotificationsRead: markAllNotificationsRead,
    resetDemoData: resetDemoData
  };

  BEM_PORTAL.SHARED_SERVICE = SHARED_SERVICE;
  // Backward-compatible alias for all Phase 2 Ormawa consumers
  BEM_PORTAL.ORMAWA_SERVICE = SHARED_SERVICE;

  // Bind public BEM_PORTAL.DATA getters dynamically to shared state so Admin updates reflect immediately
  if (BEM_PORTAL.DATA) {
    Object.defineProperty(BEM_PORTAL.DATA, "CABINET_IDENTITY", {
      enumerable: true,
      get: function () {
        return getCabinetIdentity();
      }
    });
    Object.defineProperty(BEM_PORTAL.DATA, "INFORMASI_RUANGAN", {
      enumerable: true,
      get: function () {
        return getPublishedTemplates();
      }
    });
    BEM_PORTAL.DATA.getProfilByKategori = function (kategori) {
      return getPublishedContent(kategori);
    };
    BEM_PORTAL.DATA.getNewsSorted = function () {
      return getPublishedContent("berita").sort(function (a, b) {
        return (b.tgl_publikasi || "").localeCompare(a.tgl_publikasi || "");
      });
    };
    BEM_PORTAL.DATA.getAgendaSorted = function () {
      return getPublishedContent("agenda").sort(function (a, b) {
        return (a.tanggal_agenda || "").localeCompare(b.tanggal_agenda || "");
      });
    };
  }
})(window);