(function () {
  "use strict";

  const listEl = document.getElementById("adminNotifList");
  const badgeEl = document.getElementById("adminNotifBadge");
  const bellEl = document.getElementById("adminNotifBell");
  const menuEl = document.getElementById("adminNotifMenu");

  if (!listEl) {
    return;
  }

  const notifUrl = listEl.getAttribute("data-notif-url") || "";
  const csrfName = listEl.getAttribute("data-csrf-name") || "";
  let csrfHash = listEl.getAttribute("data-csrf-hash") || "";
  const isAdmin = listEl.getAttribute("data-is-admin") === "1";
  const approveTpl = listEl.getAttribute("data-request-approve-url") || "";
  const rejectTpl = listEl.getAttribute("data-request-reject-url") || "";

  let loading = false;

  function esc(s) {
    const d = document.createElement("div");
    d.textContent = s == null ? "" : String(s);
    return d.innerHTML;
  }

  function setBadge(count) {
    if (!badgeEl) return;
    const n = Math.max(0, parseInt(String(count), 10) || 0);
    if (n < 1) {
      badgeEl.classList.add("d-none");
      badgeEl.textContent = "0";
      return;
    }
    badgeEl.classList.remove("d-none");
    badgeEl.textContent = n > 99 ? "99+" : String(n);
  }

  function patchCsrf(data) {
    if (data && data.csrfHash) {
      csrfHash = data.csrfHash;
      listEl.setAttribute("data-csrf-hash", csrfHash);
    }
  }

  function requestUrl(tpl, projectId, requestId) {
    return tpl.replace("/projects/0/", "/projects/" + projectId + "/").replace("/0/aprobar", "/" + requestId + "/aprobar").replace("/0/rechazar", "/" + requestId + "/rechazar");
  }

  function markReadUrl(id) {
    const base = notifUrl.replace(/\/json\/?$/, "");
    return base + "/" + id + "/leer";
  }

  function postJson(url, body) {
    const headers = {
      Accept: "application/json",
      "X-Requested-With": "XMLHttpRequest",
    };
    if (csrfName && csrfHash) {
      headers[csrfName] = csrfHash;
    }
    return fetch(url, {
      method: "POST",
      credentials: "same-origin",
      headers: headers,
      body: body instanceof FormData ? body : undefined,
    }).then(function (r) {
      return r.json();
    });
  }

  function renderNotifications(items) {
    if (!items || !items.length) {
      return '<li class="px-3 py-3 text-muted small">Sin notificaciones recientes.</li>';
    }
    return items
      .map(function (n) {
        const unread = !n.read_at;
        const link = n.link ? String(n.link) : "#";
        const body = n.body ? '<p class="mb-0 small text-muted">' + esc(n.body) + "</p>" : "";
        return (
          '<li class="admin-notif-item border-bottom' +
          (unread ? " admin-notif-item--unread" : "") +
          '">' +
          '<a class="d-block px-3 py-2 text-decoration-none text-body admin-notif-item__link" href="' +
          esc(link) +
          '" data-notif-id="' +
          esc(n.id) +
          '">' +
          '<strong class="d-block small">' +
          esc(n.title) +
          "</strong>" +
          body +
          '<span class="text-muted" style="font-size:0.7rem">' +
          esc(n.created_at || "") +
          "</span>" +
          "</a></li>"
        );
      })
      .join("");
  }

  function renderPendingRequests(rows) {
    if (!isAdmin || !rows || !rows.length) {
      return "";
    }
    const head =
      '<li class="dropdown-header py-2 border-bottom bg-light">Solicitudes de plano pendientes</li>';
    const body = rows
      .map(function (r) {
        const pid = parseInt(r.project_id, 10) || 0;
        const rid = parseInt(r.id, 10) || 0;
        const label = esc(r.placement_label || "Equipo");
        const proj = esc(r.project_name || "Proyecto");
        const who = esc(r.requester_name || "Instalador");
        return (
          '<li class="px-3 py-2 border-bottom admin-notif-pending">' +
          '<div class="small"><strong>' +
          label +
          "</strong> · " +
          proj +
          "</div>" +
          '<div class="text-muted mb-2">Solicita: ' +
          who +
          "</div>" +
          '<div class="d-flex gap-1 flex-wrap">' +
          '<button type="button" class="btn btn-sm btn-success admin-notif-approve" data-project-id="' +
          pid +
          '" data-request-id="' +
          rid +
          '">Autorizar</button>' +
          '<button type="button" class="btn btn-sm btn-outline-secondary admin-notif-reject" data-project-id="' +
          pid +
          '" data-request-id="' +
          rid +
          '">Rechazar</button>' +
          '<a class="btn btn-sm btn-link" href="' +
          esc(siteUrlForProjectPlano(pid)) +
          '">Ver plano</a>' +
          "</div></li>"
        );
      })
      .join("");
    return head + body;
  }

  function siteUrlForProjectPlano(projectId) {
    if (!projectId) return "#";
    const path = "/projects/" + projectId + "/plano";
    if (location.origin) {
      return location.origin + path;
    }
    return path;
  }

  function bindListActions() {
    listEl.querySelectorAll(".admin-notif-item__link").forEach(function (a) {
      a.addEventListener("click", function () {
        const id = a.getAttribute("data-notif-id");
        if (!id) return;
        const fd = new FormData();
        if (csrfName) fd.append(csrfName, csrfHash);
        postJson(markReadUrl(id), fd).then(function (data) {
          patchCsrf(data);
          if (data && data.ok) {
            setBadge(data.unread);
          }
        });
      });
    });

    listEl.querySelectorAll(".admin-notif-approve").forEach(function (btn) {
      btn.addEventListener("click", function (ev) {
        ev.preventDefault();
        reviewRequest(btn, "approve");
      });
    });

    listEl.querySelectorAll(".admin-notif-reject").forEach(function (btn) {
      btn.addEventListener("click", function (ev) {
        ev.preventDefault();
        reviewRequest(btn, "reject");
      });
    });
  }

  function reviewRequest(btn, action) {
    const projectId = parseInt(btn.getAttribute("data-project-id"), 10) || 0;
    const requestId = parseInt(btn.getAttribute("data-request-id"), 10) || 0;
    if (!projectId || !requestId) return;
    btn.disabled = true;
    const tpl = action === "approve" ? approveTpl : rejectTpl;
    const url = requestUrl(tpl, projectId, requestId);
    const fd = new FormData();
    if (csrfName) fd.append(csrfName, csrfHash);
    postJson(url, fd)
      .then(function (data) {
        patchCsrf(data);
        if (data && data.ok) {
          loadNotifications();
        } else {
          btn.disabled = false;
          window.alert((data && data.error) || "No se pudo procesar la solicitud.");
        }
      })
      .catch(function () {
        btn.disabled = false;
        window.alert("Error de red.");
      });
  }

  function loadNotifications() {
    if (!notifUrl || loading) return;
    loading = true;
    listEl.innerHTML = '<li class="px-3 py-3 text-muted small">Cargando…</li>';
    fetch(notifUrl, { credentials: "same-origin", headers: { Accept: "application/json" } })
      .then(function (r) {
        return r.json();
      })
      .then(function (data) {
        patchCsrf(data);
        if (!data || !data.ok) {
          listEl.innerHTML = '<li class="px-3 py-3 text-danger small">No se pudieron cargar.</li>';
          return;
        }
        setBadge(data.unread);
        const html =
          renderPendingRequests(data.pending_requests) + renderNotifications(data.notifications);
        listEl.innerHTML = html || '<li class="px-3 py-3 text-muted small">Sin notificaciones.</li>';
        bindListActions();
      })
      .catch(function () {
        listEl.innerHTML = '<li class="px-3 py-3 text-danger small">Error de red.</li>';
      })
      .finally(function () {
        loading = false;
      });
  }

  if (bellEl) {
    bellEl.addEventListener("show.bs.dropdown", loadNotifications);
  }
  if (menuEl) {
    menuEl.addEventListener("show.bs.dropdown", loadNotifications);
  }

  document.addEventListener("obra:notifications-changed", loadNotifications);

  loadNotifications();
})();
