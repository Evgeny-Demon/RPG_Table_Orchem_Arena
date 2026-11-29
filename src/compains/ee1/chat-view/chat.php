<script>
    const activeCompanyId =276;
</script>
<head>
    <link rel="stylesheet" href="/assets/css/chat.css">
</head>

<aside class="company-chat">

    <header class="company-chat__header">
        <h2>Чат компании</h2>
        <span>Общий канал</span>
    </header>

    <section
        class="company-chat__messages"
        id="companyChatMessages"
        aria-live="polite"
    >
        <div class="company-chat__empty">
            Здесь пока нет сообщений
        </div>
    </section>

    
<form id="companyChatForm">
    <input type="hidden" name="action_id" value="write-chat">

    <textarea
        name="write-chat"
        placeholder="Введите сообщение"
        required
        rows="1"
    ></textarea>

    <button type="submit">Отправить</button>
</form>


</aside>

<script src="https://unpkg.com/centrifuge@5.4.0/dist/centrifuge.js"></script>
<script src="/assets/js/chat.js"></script>