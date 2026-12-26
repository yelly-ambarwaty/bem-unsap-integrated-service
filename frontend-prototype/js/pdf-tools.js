(function (global) {
  "use strict";

  const BEM_PORTAL = (global.BEM_PORTAL = global.BEM_PORTAL || {});
  const MAX_UPLOAD_BYTES = 10 * 1024 * 1024; // 10 MB per PRD KNF-01

  function formatBytes(bytes) {
    if (typeof bytes !== "number" || isNaN(bytes) || bytes < 0) return "-";
    if (bytes < 1024) return bytes + " B";
    if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(1) + " KB";
    return (bytes / (1024 * 1024)).toFixed(2) + " MB";
  }

  function readFileArrayBuffer(file) {
    if (!file) return Promise.reject(new Error("Berkas tidak ditemukan."));
    if (typeof file.arrayBuffer === "function") {
      return file.arrayBuffer();
    }
    return new Promise(function (resolve, reject) {
      const reader = new FileReader();
      reader.onload = function () {
        resolve(reader.result);
      };
      reader.onerror = function () {
        reject(new Error("Gagal membaca isi berkas."));
      };
      reader.readAsArrayBuffer(file);
    });
  }

  function bytesToAscii(bytes, start, end) {
    const slice = bytes.subarray(start || 0, end || bytes.length);
    let out = "";
    const chunk = 8192;
    for (let i = 0; i < slice.length; i += chunk) {
      out += String.fromCharCode.apply(null, slice.subarray(i, i + chunk));
    }
    return out;
  }

  function asciiToBytes(str) {
    const arr = new Uint8Array(str.length);
    for (let i = 0; i < str.length; i++) {
      arr[i] = str.charCodeAt(i) & 0xff;
    }
    return arr;
  }

  function escapePdfText(text) {
    // Normalize non-ASCII characters safely for WinAnsi/Helvetica Type1
    const clean = String(text || "")
      .replace(/[\u2013\u2014]/g, "-")
      .replace(/[^\x20-\x7E]/g, " ");
    return clean.replace(/\\/g, "\\\\").replace(/\(/g, "\\(").replace(/\)/g, "\\)");
  }

  function computeBufferDigest(arrayBuffer) {
    const bytes = new Uint8Array(arrayBuffer);
    if (global.crypto && global.crypto.subtle && typeof global.crypto.subtle.digest === "function") {
      return global.crypto.subtle
        .digest("SHA-256", bytes)
        .then(function (hashBuf) {
          const hashArr = Array.from(new Uint8Array(hashBuf));
          return hashArr
            .map(function (b) {
              return b.toString(16).padStart(2, "0");
            })
            .join("");
        })
        .catch(function () {
          return fallbackFingerprint(bytes);
        });
    }
    return Promise.resolve(fallbackFingerprint(bytes));
  }

  function fallbackFingerprint(bytes) {
    let h = 2166136261;
    for (let i = 0; i < bytes.length; i++) {
      h ^= bytes[i];
      h = Math.imul(h, 16777619);
    }
    return "fnv1a-" + (h >>> 0).toString(16).padStart(8, "0") + "-len" + bytes.length;
  }

  function validatePdfFile(file) {
    if (!file) {
      return Promise.resolve({ valid: false, error: "Silakan pilih berkas berformat PDF." });
    }
    const fileName = file.name || "";
    if (!/\.pdf$/i.test(fileName)) {
      return Promise.resolve({
        valid: false,
        error: "Format berkas ditolak. Hanya berkas berekstensi .pdf yang diperbolehkan."
      });
    }
    if (file.type && file.type !== "application/pdf" && file.type !== "application/x-pdf") {
      return Promise.resolve({
        valid: false,
        error: "Tipe MIME berkas tidak valid. Pastikan berkas adalah dokumen PDF."
      });
    }
    if (file.size <= 0) {
      return Promise.resolve({ valid: false, error: "Berkas PDF kosong atau tidak terbaca." });
    }
    if (file.size > MAX_UPLOAD_BYTES) {
      return Promise.resolve({
        valid: false,
        error: "Ukuran berkas melebihi batas maksimal 10 MB (" + formatBytes(file.size) + ")."
      });
    }
    return readFileArrayBuffer(file.slice(0, 5))
      .then(function (buf) {
        const sig = bytesToAscii(new Uint8Array(buf), 0, 5);
        if (sig !== "%PDF-") {
          return { valid: false, error: "Isi berkas tidak memiliki header PDF (%PDF-) yang valid." };
        }
        return {
          valid: true,
          error: null,
          format: "PDF",
          fileName: fileName,
          fileSize: file.size,
          sizeText: formatBytes(file.size)
        };
      })
      .catch(function () {
        return { valid: false, error: "Gagal memverifikasi header berkas PDF." };
      });
  }

  function validateDocxFile(file) {
    if (!file) {
      return Promise.resolve({ valid: false, error: "Silakan pilih berkas berformat DOCX." });
    }
    const fileName = file.name || "";
    if (!/\.docx$/i.test(fileName)) {
      return Promise.resolve({
        valid: false,
        error: "Format berkas ditolak. Hanya berkas .docx atau .pdf yang diperbolehkan."
      });
    }
    const allowedDocxMimes = [
      "application/vnd.openxmlformats-officedocument.wordprocessingml.document",
      "application/zip",
      "application/octet-stream"
    ];
    if (file.type && allowedDocxMimes.indexOf(file.type) === -1) {
      return Promise.resolve({
        valid: false,
        error: "Tipe MIME berkas tidak sesuai dengan dokumen DOCX."
      });
    }
    if (file.size <= 0) {
      return Promise.resolve({ valid: false, error: "Berkas DOCX kosong atau rusak." });
    }
    if (file.size > MAX_UPLOAD_BYTES) {
      return Promise.resolve({
        valid: false,
        error: "Ukuran berkas melebihi batas maksimal 10 MB (" + formatBytes(file.size) + ")."
      });
    }

    return readFileArrayBuffer(file)
      .then(function (buf) {
        const bytes = new Uint8Array(buf);
        // Verify ZIP Local File Header magic PK\x03\x04
        if (bytes.length < 64 || bytes[0] !== 0x50 || bytes[1] !== 0x4b || bytes[2] !== 0x03 || bytes[3] !== 0x04) {
          return { valid: false, error: "Signature arsip ZIP OpenXML DOCX tidak valid." };
        }
        // Inspect package structure entries inside the ZIP directory bytes
        const ascii = bytesToAscii(bytes, 0, bytes.length);
        const hasContentTypes = ascii.indexOf("[Content_Types].xml") !== -1;
        const hasWordDoc = ascii.indexOf("word/document.xml") !== -1;
        if (!hasContentTypes || !hasWordDoc) {
          return {
            valid: false,
            error:
              "Berkas ZIP tidak memiliki struktur paket OpenXML DOCX ([Content_Types].xml dan word/document.xml)."
          };
        }
        return {
          valid: true,
          error: null,
          format: "DOCX",
          fileName: fileName,
          fileSize: file.size,
          sizeText: formatBytes(file.size)
        };
      })
      .catch(function () {
        return { valid: false, error: "Gagal membaca struktur paket berkas DOCX." };
      });
  }

  function validateTemplateFile(file) {
    if (!file) {
      return Promise.resolve({ valid: false, error: "Silakan pilih berkas template DOCX atau PDF." });
    }
    const name = file.name || "";
    if (/\.pdf$/i.test(name)) return validatePdfFile(file);
    if (/\.docx$/i.test(name)) return validateDocxFile(file);
    return Promise.resolve({
      valid: false,
      error: "Format berkas tidak didukung. Unggah berkas .docx atau .pdf (maksimal 10 MB)."
    });
  }

  // Build standalone valid %PDF-1.4 document from lines
  function buildStandalonePdfBlob(lines) {
    const streamLines = ["BT", "/F1 11 Tf", "50 770 Td", "15 TL"];
    for (let i = 0; i < lines.length; i++) {
      const safe = escapePdfText(lines[i]);
      if (i === 0) {
        streamLines.push("(" + safe + ") Tj");
      } else {
        streamLines.push("T* (" + safe + ") Tj");
      }
    }
    streamLines.push("ET");
    const streamData = streamLines.join("\n") + "\n";

    const objs = [
      "1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n",
      "2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n",
      "3 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>\nendobj\n",
      "4 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>\nendobj\n",
      "5 0 obj\n<< /Length " + streamData.length + " >>\nstream\n" + streamData + "endstream\nendobj\n"
    ];

    const header = "%PDF-1.4\n";
    const parts = [asciiToBytes(header)];
    let offset = header.length;
    const offsets = [];

    objs.forEach(function (obj) {
      offsets.push(offset);
      const b = asciiToBytes(obj);
      parts.push(b);
      offset += b.length;
    });

    const xrefStart = offset;
    const xrefLines = ["xref", "0 " + (objs.length + 1), "0000000000 65535 f "];
    offsets.forEach(function (off) {
      xrefLines.push(String(off).padStart(10, "0") + " 00000 n ");
    });
    const trailer =
      xrefLines.join("\n") +
      "\ntrailer\n<< /Size " +
      (objs.length + 1) +
      " /Root 1 0 R >>\nstartxref\n" +
      xrefStart +
      "\n%%EOF\n";
    parts.push(asciiToBytes(trailer));

    return new Blob(parts, { type: "application/pdf" });
  }

  // Attempt PDF 1.4 incremental page append for uncompressed classic PDFs
  function tryAppendValidationPage(sourceArrayBuffer, validationLines) {
    try {
      const srcBytes = new Uint8Array(sourceArrayBuffer);
      const srcAscii = bytesToAscii(srcBytes, 0, srcBytes.length);

      // Must start with %PDF- and NOT rely on PDF 1.5+ /Type /XRef compressed xref streams
      if (!srcAscii.startsWith("%PDF-") || srcAscii.indexOf("/Type /XRef") !== -1 || srcAscii.indexOf("/Type/XRef") !== -1) {
        return null;
      }

      const startxrefMatch = srcAscii.match(/startxref\s+(\d+)\s+%%EOF[\s\r\n]*$/);
      if (!startxrefMatch) return null;
      const prevXrefOffset = parseInt(startxrefMatch[1], 10);

      // Locate last classic trailer
      const trailerIdx = srcAscii.lastIndexOf("trailer");
      if (trailerIdx === -1) return null;
      const trailerSlice = srcAscii.slice(trailerIdx);
      const sizeMatch = trailerSlice.match(/\/Size\s+(\d+)/);
      const rootMatch = trailerSlice.match(/\/Root\s+(\d+)\s+\d+\s+R/);
      if (!sizeMatch || !rootMatch) return null;

      const oldSize = parseInt(sizeMatch[1], 10);
      const rootRef = rootMatch[1];

      // Locate latest Root -> Pages object (handles PDFs with prior incremental updates)
      const rootObjRegex = new RegExp("\\b" + rootRef + "\\s+0\\s+obj\\b[\\s\\S]*?\\/Pages\\s+(\\d+)\\s+0\\s+R", "g");
      let rootObjMatch = null;
      let tmpRoot = null;
      while ((tmpRoot = rootObjRegex.exec(srcAscii)) !== null) {
        rootObjMatch = tmpRoot;
      }
      if (!rootObjMatch) return null;
      const pagesId = parseInt(rootObjMatch[1], 10);

      const pagesObjRegex = new RegExp("\\b" + pagesId + "\\s+0\\s+obj\\s*<<([\\s\\S]*?)>>\\s*endobj", "g");
      let pagesObjMatch = null;
      let tmpPages = null;
      while ((tmpPages = pagesObjRegex.exec(srcAscii)) !== null) {
        pagesObjMatch = tmpPages;
      }
      if (!pagesObjMatch) return null;

      const pagesDict = pagesObjMatch[1];
      const kidsMatch = pagesDict.match(/\/Kids\s*\[([^\]]+)\]/);
      const countMatch = pagesDict.match(/\/Count\s+(\d+)/);
      if (!kidsMatch || !countMatch) return null;

      const existingKids = kidsMatch[1].trim();
      const newCount = parseInt(countMatch[1], 10) + 1;

      const newPageId = oldSize;
      const newFontId = oldSize + 1;
      const newStreamId = oldSize + 2;
      const newSize = oldSize + 3;

      const streamLines = ["BT", "/F1 11 Tf", "50 770 Td", "15 TL"];
      for (let i = 0; i < validationLines.length; i++) {
        const safe = escapePdfText(validationLines[i]);
        streamLines.push(i === 0 ? "(" + safe + ") Tj" : "T* (" + safe + ") Tj");
      }
      streamLines.push("ET");
      const streamData = streamLines.join("\n") + "\n";

      const updatedPagesObj =
        pagesId +
        " 0 obj\n<< /Type /Pages /Kids [" +
        existingKids +
        " " +
        newPageId +
        " 0 R] /Count " +
        newCount +
        " >>\nendobj\n";
      const pageObj =
        newPageId +
        " 0 obj\n<< /Type /Page /Parent " +
        pagesId +
        " 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 " +
        newFontId +
        " 0 R >> >> /Contents " +
        newStreamId +
        " 0 R >>\nendobj\n";
      const fontObj =
        newFontId + " 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>\nendobj\n";
      const streamObj =
        newStreamId +
        " 0 obj\n<< /Length " +
        streamData.length +
        " >>\nstream\n" +
        streamData +
        "endstream\nendobj\n";

      let offset = srcBytes.length;
      const prefixNewline = srcAscii.endsWith("\n") ? "" : "\n";
      const prefixBytes = asciiToBytes(prefixNewline);
      offset += prefixBytes.length;

      const offPages = offset;
      const bPages = asciiToBytes(updatedPagesObj);
      offset += bPages.length;

      const offPage = offset;
      const bPage = asciiToBytes(pageObj);
      offset += bPage.length;

      const offFont = offset;
      const bFont = asciiToBytes(fontObj);
      offset += bFont.length;

      const offStream = offset;
      const bStream = asciiToBytes(streamObj);
      offset += bStream.length;

      const xrefOffset = offset;
      const xrefStr =
        "xref\n" +
        pagesId +
        " 1\n" +
        String(offPages).padStart(10, "0") +
        " 00000 n \n" +
        newPageId +
        " 3\n" +
        String(offPage).padStart(10, "0") +
        " 00000 n \n" +
        String(offFont).padStart(10, "0") +
        " 00000 n \n" +
        String(offStream).padStart(10, "0") +
        " 00000 n \n" +
        "trailer\n<< /Size " +
        newSize +
        " /Root " +
        rootRef +
        " 0 R /Prev " +
        prevXrefOffset +
        " >>\nstartxref\n" +
        xrefOffset +
        "\n%%EOF\n";

      return new Blob([srcBytes, prefixBytes, bPages, bPage, bFont, bStream, asciiToBytes(xrefStr)], {
        type: "application/pdf"
      });
    } catch (_err) {
      return null;
    }
  }

  function generateApprovalPdf(options) {
    const letter = options.letter;
    const orgName = options.orgName || "-";
    const adminName = options.adminName || "Admin BEM UNSAP";
    const approvedAtText = options.approvedAtText || "";
    const sourceBuffer = options.sourceBuffer || null;
    const sourceFileName = options.sourceFileName || "-";

    if (!letter) {
      return Promise.resolve({ ok: false, error: "Data surat tidak ditemukan." });
    }

    const digestPromise = sourceBuffer ? computeBufferDigest(sourceBuffer) : Promise.resolve(null);

    return digestPromise.then(function (digest) {
      const validationLines = [
        "VALIDASI DEMONSTRASI - BUKAN DOKUMEN RESMI",
        "================================================================",
        "LEMBAR VALIDASI INTERNAL E-SURAT BEM UNSAP",
        "",
        "Nomor Surat     : " + letter.nomor_surat,
        "Organisasi      : " + orgName,
        "Jenis Surat     : " + letter.jenis_surat,
        "Perihal         : " + letter.perihal,
        "Versi Dokumen   : Versi " + (letter.current_version || 1),
        "Berkas Sumber   : " + sourceFileName,
        "Status          : Disetujui",
        "Waktu Validasi  : " + approvedAtText,
        "Admin Peninjau  : " + adminName,
        "Sidik Berkas    : " + (digest ? digest.slice(0, 32) : "Terkait arsip berkas lokal"),
        "",
        "----------------------------------------------------------------",
        "KETERANGAN PENTING:",
        "1. Ini adalah VALIDASI DEMONSTRASI - BUKAN DOKUMEN RESMI.",
        "2. Tanda validasi bersifat internal pada sistem BEM UNSAP,",
        "   BUKAN tanda tangan elektronik tersertifikasi.",
        "3. Dokumen asli dan riwayat revisi tetap dipertahankan terpisah."
      ];

      if (sourceBuffer) {
        const mergedBlob = tryAppendValidationPage(sourceBuffer, validationLines);
        if (mergedBlob) {
          return {
            ok: true,
            blob: mergedBlob,
            mode: "appended_page",
            digest: digest
          };
        }
      }

      const standaloneBlob = buildStandalonePdfBlob(validationLines);
      return {
        ok: true,
        blob: standaloneBlob,
        mode: sourceBuffer ? "derived_validation_sheet" : "fixture_derived_validation_sheet",
        digest: digest
      };
    });
  }

  BEM_PORTAL.PDF_TOOLS = {
    MAX_UPLOAD_BYTES: MAX_UPLOAD_BYTES,
    formatBytes: formatBytes,
    readFileArrayBuffer: readFileArrayBuffer,
    validatePdfFile: validatePdfFile,
    validateDocxFile: validateDocxFile,
    validateTemplateFile: validateTemplateFile,
    generateApprovalPdf: generateApprovalPdf
  };
})(window);
