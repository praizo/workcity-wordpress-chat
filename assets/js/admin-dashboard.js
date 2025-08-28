(function ($) {
  let sessionId = 0;
  let lastId = 0;

 function appendMessage(m) {
  // If role=admin → always show Admin
  // Otherwise show the client’s name
  const who = m.role === "admin" ? "Admin" : m.author_name;

  const $row = $('<div class="row">')
    .append($('<span class="who">').text(who + ": "))
    .append($('<span class="text">').html(m.content))
    .append($('<span class="time">').text(m.time || ""));
  $("#admin-messages").append($row);
  $("#admin-messages").scrollTop(1e9);
}

  function loadHistory() {
    if (!sessionId) return;
    $.get(
      WORKCITY_CHAT_ADMIN.ajax_url,
      {
        action: "workcity_poll_messages",
        nonce: WORKCITY_CHAT_ADMIN.nonce,
        session_id: sessionId,
        since: 0,
      },
      function (res) {
        if (res && res.success && res.data.messages) {
          $("#admin-messages").empty();
          res.data.messages.forEach(appendMessage);
          if (res.data.messages.length) {
            lastId = res.data.messages[res.data.messages.length - 1].id;
          }
        }
      },
      "json"
    );
  }

  function poll() {
    if (!sessionId) return;
    $.get(
      WORKCITY_CHAT_ADMIN.ajax_url,
      {
        action: "workcity_poll_messages",
        nonce: WORKCITY_CHAT_ADMIN.nonce,
        session_id: sessionId,
        since: lastId,
      },
      function (res) {
        if (res && res.success && res.data.messages) {
          res.data.messages.forEach((m) => {
            appendMessage(m);
            lastId = m.id;
          });
        }
        setTimeout(poll, 3000);
      },
      "json"
    );
  }

  $(document).on("click", ".open-session", function () {
    sessionId = parseInt($(this).data("session-id"), 10);
    $("#admin-messages").empty();
    $("#session-info").text(
      $(this).data("client-name") +
        ($(this).data("product-name")
          ? " — " + $(this).data("product-name")
          : "")
    );
    lastId = 0;
    loadHistory();
    poll();
  });

  $("#admin-reply").on("submit", function (e) {
    e.preventDefault();
    const text = $("#admin-reply-input").val().trim();
    if (!text || !sessionId) return;
    $.post(
      WORKCITY_CHAT_ADMIN.ajax_url,
      {
        action: "workcity_send_message",
        nonce: WORKCITY_CHAT_ADMIN.nonce,
        session_id: sessionId,
        content: text,
      },
      function (res) {
        if (res && res.success) {
          $("#admin-reply-input").val("");
          appendMessage({
  author_name: "Admin",
  role: "admin",
  content: text.replace(/</g, "&lt;"),
  time: new Date().toLocaleString(),
  id: res.data.message_id,
});


          lastId = res.data.message_id;
        }
      },
      "json"
    );
  });
})(jQuery);
