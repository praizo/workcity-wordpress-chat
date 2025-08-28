(function ($) {
  let sessionId = 0;
  let lastId = 0;
  const $widget = $(".workcity-chat-widget");
  if (!$widget.length) return;

  const productId = parseInt($widget.data("product-id") || 0, 10);

  function appendMessage(m) {
    let who;

    if (WORKCITY_CHAT.is_admin) {
      // Admin view
      if (m.role === "admin") {
        who = "You"; // admin writing
      } else {
        who = m.author_name || "Client"; // show actual client name
      }
    } else {
      // Client view
      if (m.role === "client" && m.author == WORKCITY_CHAT.user_id) {
        who = "You";
      } else if (m.role === "admin") {
        who = "Support";
      } else {
        who = m.author_name || "Guest";
      }
    }

    const $row = $('<div class="row">')
      .append($('<span class="who">').text(who + ": "))
      .append($('<span class="text">').html(m.content))
      .append($('<span class="time">').text(m.time || ""));
    $("#workcity-chat-messages").append($row);
    $("#workcity-chat-messages").scrollTop(1e9);
  }

  // ✅ Load full history when session starts
  function loadHistory() {
    if (!sessionId) return;
    $.ajax({
      url: WORKCITY_CHAT.ajax_url,
      method: "GET",
      dataType: "json",
      data: {
        action: "workcity_poll_messages",
        nonce: WORKCITY_CHAT.nonce,
        session_id: sessionId,
        since: 0, // fetch everything
      },
    }).done(function (res) {
      if (res.success && res.data && res.data.messages) {
        $("#workcity-chat-messages").empty();
        res.data.messages.forEach((m) => {
          appendMessage(m);
          lastId = m.id;
        });
      }
    });
  }

  // ✅ Poll only for new messages
  function poll() {
    if (!sessionId) return;
    $.ajax({
      url: WORKCITY_CHAT.ajax_url,
      method: "GET",
      dataType: "json",
      data: {
        action: "workcity_poll_messages",
        nonce: WORKCITY_CHAT.nonce,
        session_id: sessionId,
        since: lastId, // fetch only new
      },
    })
      .done(function (res) {
        if (res.success && res.data && res.data.messages) {
          res.data.messages.forEach((m) => {
            appendMessage(m);
            lastId = m.id;
          });
        }
      })
      .always(function () {
        setTimeout(poll, 3000);
      });
  }

  $("#workcity-chat-form").on("submit", function (e) {
    e.preventDefault();
    const text = $("#workcity-chat-input").val().trim();
    if (!text) return;

    $.post(
      WORKCITY_CHAT.ajax_url,
      {
        action: "workcity_send_message",
        nonce: WORKCITY_CHAT.nonce,
        session_id: sessionId,
        product_id: productId,
        content: text,
      },
      function (res) {
        if (res && res.success) {
          // update session ID if new
          if (!sessionId) {
            sessionId = res.data.session_id;
            loadHistory(); // fetch history after new session created
            poll(); // start polling
          }
          $("#workcity-chat-input").val("");
          // optimistic append (include role so it renders as "You")
          appendMessage({
            author: WORKCITY_CHAT.user_id,
            author_name: "You",
            role: "client",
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

  // simple collapse toggle
  $(".workcity-chat-toggle").on("click", function () {
    const body = $(".workcity-chat-body, .workcity-chat-form");
    const visible = body.is(":visible");
    body.toggle(!visible);
    $(this)
      .attr("aria-expanded", String(!visible))
      .text(visible ? "+" : "–");

    // ✅ load history & start polling when opened
    if (!visible && sessionId) {
      loadHistory();
      poll();
    }
  });

  document.addEventListener("DOMContentLoaded", function () {
    const widget = document.querySelector(".workcity-chat-widget");
    const toggleBtn = document.getElementById("wc-theme-toggle");

    // Default to light
    widget.classList.add("wc-light");

    toggleBtn.addEventListener("click", () => {
      if (widget.classList.contains("wc-light")) {
        widget.classList.remove("wc-light");
        widget.classList.add("wc-dark");
        toggleBtn.textContent = "☀️";
      } else {
        widget.classList.remove("wc-dark");
        widget.classList.add("wc-light");
        toggleBtn.textContent = "🌙";
      }
    });
  });
})(jQuery);
