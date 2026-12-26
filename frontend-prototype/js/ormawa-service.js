(function (global) {
  "use strict";

  const BEM_PORTAL = (global.BEM_PORTAL = global.BEM_PORTAL || {});

  // Thin compatibility alias: all Ormawa and Admin pages share BEM_PORTAL.SHARED_SERVICE
  if (BEM_PORTAL.SHARED_SERVICE && !BEM_PORTAL.ORMAWA_SERVICE) {
    BEM_PORTAL.ORMAWA_SERVICE = BEM_PORTAL.SHARED_SERVICE;
  }
})(window);
