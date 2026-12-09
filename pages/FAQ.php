<?php include '../includes/public_header.php'; ?>
<head>
    <title> MajamaMeet | FAQ </title>
</head>

<div class="content">
    <h2>❓ Frequently Asked Questions</h2>
    <p class="faq-subtitle">Find quick answers to the most common questions about MajamaMeet.</p>

    <!-- 🔍 Search Bar -->
    <input type="text" id="faqSearch" placeholder="🔍 Search your question..." onkeyup="searchFAQ()">

    <div class="faq-container">

        <div class="faq-item">
            <button class="faq-question">
                <span>What is MajamaMeet?</span>
                <span class="icon">+</span>
            </button>
            <div class="faq-answer">
                <p>MajamaMeet is a student-friendly event management platform where you can create, host, and join events with ease.</p>
            </div>
        </div>

        <div class="faq-item">
            <button class="faq-question">
                <span>Is MajamaMeet free to use?</span>
                <span class="icon">+</span>
            </button>
            <div class="faq-answer">
                <p>Yes ✅ MajamaMeet is completely free for students to create and join events.</p>
            </div>
        </div>

        <div class="faq-item">
            <button class="faq-question">
                <span>Do I need an account to join events?</span>
                <span class="icon">+</span>
            </button>
            <div class="faq-answer">
                <p>Yes, you’ll need a free account to join or host events. Don’t worry—it only takes a few seconds to sign up!</p>
            </div>
        </div>

        <div class="faq-item">
            <button class="faq-question">
                <span>How do I create a new event?</span>
                <span class="icon">+</span>
            </button>
            <div class="faq-answer">
                <p>After logging in, go to your dashboard and click on <strong>“Create Event”</strong>. Fill in the details and your event will be live in no time.</p>
            </div>
        </div>

        <div class="faq-item">
            <button class="faq-question">
                <span>How do I join an event?</span>
                <span class="icon">+</span>
            </button>
            <div class="faq-answer">
                <p>Click on <strong>“Join Event”</strong> in the menu, enter the event code shared by the host, and you’ll be added instantly.</p>
            </div>
        </div>

        <div class="faq-item">
            <button class="faq-question">
                <span>What is an event code?</span>
                <span class="icon">+</span>
            </button>
            <div class="faq-answer">
                <p>An event code is a unique ID generated for each event. Think of it like a secret key 🔑 to join the event.</p>
            </div>
        </div>

        <div class="faq-item">
            <button class="faq-question">
                <span>How does ticket QR scanning work?</span>
                <span class="icon">+</span>
            </button>
            <div class="faq-answer">
                <p>Every participant gets a digital ticket with a QR code 🎟️. Hosts can scan it at the venue to validate your entry securely.</p>
            </div>
        </div>

        <div class="faq-item">
            <button class="faq-question">
                <span>I forgot my password. How can I reset it?</span>
                <span class="icon">+</span>
            </button>
            <div class="faq-answer">
                <p>On the login page, click <strong>“Forgot Password”</strong> and follow the guided steps to reset your password safely.</p>
            </div>
        </div>

        <div class="faq-item">
            <button class="faq-question">
                <span>Can I remove participants from my event?</span>
                <span class="icon">+</span>
            </button>
            <div class="faq-answer">
                <p>Yes. As a host, you can view your participants list and remove anyone if needed.</p>
            </div>
        </div>

        <div class="faq-item">
            <button class="faq-question">
                <span>How can I contact the MajamaMeet team?</span>
                <span class="icon">+</span>
            </button>
            <div class="faq-answer">
                <p>You can reach us via the <a href="../pages/contact.php">Contact Us</a> page. Our team usually responds within 24 hours ⏰.</p>
            </div>
        </div>

        

    </div>
</div>


<!-- ✅ Styling -->
<link rel="stylesheet" href="../frontend/SajavatSheet/FAQ.css">

<!-- ✅ Script for Accordion + Search -->
<script>
document.querySelectorAll(".faq-question").forEach(button => {
    button.addEventListener("click", () => {
        const item = button.parentElement;
        item.classList.toggle("active");
    });
});

function searchFAQ() {
    let input = document.getElementById("faqSearch").value.toLowerCase();
    let faqItems = document.querySelectorAll(".faq-item");

    faqItems.forEach(item => {
        let text = item.innerText.toLowerCase();
        item.style.display = text.includes(input) ? "block" : "none";
    });
}
</script>

<?php include '../includes/footer.php'; ?>
