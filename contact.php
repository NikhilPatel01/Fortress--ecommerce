<?php
require_once 'db.php';
$page_title = "Contact Us";

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    require_once 'mail.php';

    $name = $_POST['name'];
    $email = $_POST['email'];
    $subject = $_POST['subject'];
    $message = $_POST['message'];

    // EMAIL TO ADMIN
    Mailer::sendMail(
        "nikpatel252005@gmail.com",
        "New Contact Message: " . $subject,
        "
        <h3>New Message Received</h3>
        <b>Name:</b> $name <br>
        <b>Email:</b> $email <br><br>
        <b>Message:</b><br>
        $message
        "
    );

    // AUTO REPLY TO USER
    Mailer::sendMail(
        $email,
        "Fortress Support - Message Received",
        "
        <h2>Hello $name,</h2>
        <p>We have received your message successfully.</p>
        <p>Our team will respond within 24 hours.</p>
        <br>
        <p>Thank you for contacting Fortress.</p>
        <br>
        <b>Fortress Support Team</b>
        "
    );

    $success = "Message sent successfully!";
}

require_once 'header.php';
?>

<style>
    .contact-container {
        max-width: 1000px;
        margin: 80px auto;
        padding: 0 20px;
        min-height: calc(100vh - 200px);
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 60px;
    }
    .contact-info h1 {
        font-size: 3rem;
        margin-bottom: 20px;
    }
    .contact-info p {
        color: var(--text-secondary);
        font-size: 1.1rem;
        margin-bottom: 40px;
        line-height: 1.8;
    }
    .info-item {
        display: flex;
        align-items: center;
        gap: 20px;
        margin-bottom: 30px;
    }
    .info-icon {
        width: 50px;
        height: 50px;
        background: rgba(234, 179, 8, 0.1);
        color: var(--primary-color);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    .info-text h4 {
        margin-bottom: 5px;
        font-size: 1.1rem;
    }
    .info-text p {
        margin: 0;
        font-size: 0.95rem;
    }
    
    .contact-form {
        background: var(--surface-color);
        padding: 40px;
        border-radius: 20px;
        border: 1px solid rgba(255,255,255,0.05);
        box-shadow: 0 20px 40px rgba(0,0,0,0.3);
    }
    .form-group {
        margin-bottom: 20px;
    }
    .form-group label {
        display: block;
        margin-bottom: 8px;
        color: var(--text-secondary);
        font-size: 0.9rem;
    }
    .form-group input, .form-group textarea {
        width: 100%;
        padding: 12px 15px;
        border-radius: 10px;
        border: 1px solid rgba(255,255,255,0.1);
        background: rgba(0,0,0,0.2);
        color: white;
        font-family: inherit;
        outline: none;
        transition: all var(--transition-speed);
    }
    .form-group textarea {
        resize: vertical;
        min-height: 120px;
    }
    .form-group input:focus, .form-group textarea:focus {
        border-color: var(--primary-color);
        box-shadow: 0 0 0 2px rgba(234, 179, 8, 0.2);
    }
    .msg {
        padding: 15px;
        border-radius: 10px;
        margin-bottom: 25px;
        font-weight: 500;
    }
    .msg.success {
        background: rgba(34, 197, 94, 0.1);
        color: #4ade80;
        border: 1px solid rgba(34, 197, 94, 0.2);
    }
    .msg.error {
        background: rgba(239, 68, 68, 0.1);
        color: #f87171;
        border: 1px solid rgba(239, 68, 68, 0.2);
    }

    @media (max-width: 768px) {
        .contact-container {
            grid-template-columns: 1fr;
        }
    }
</style>

<main class="contact-container">
    <div class="contact-info">
        <h1>Get in Touch</h1>
        <p>Have a question about a product, your order, or just want to say hello? Drop us a line and our support team will get back to you within 24 hours.</p>

        <div class="info-item">
            <div class="info-icon"><i data-lucide="map-pin"></i></div>
            <div class="info-text">
                <h4>Headquarters</h4>
                <p>Ahmedabad, Gujarat, India<br>380001</p>
            </div>
        </div>

        <div class="info-item">
            <div class="info-icon"><i data-lucide="phone"></i></div>
            <div class="info-text">
                <h4>Phone</h4>
                <p>+91 98765 43210</p>
            </div>
        </div>

        <div class="info-item">
            <div class="info-icon"><i data-lucide="mail"></i></div>
            <div class="info-text">
                <h4>Email</h4>
                <p><a href="mailto:support@fortress.com" class="hover:text-primary transition-colors">support@fortress.com</a></p>
            </div>
        </div>
    </div>

    <div class="contact-form">
        <h3 style="font-size: 1.5rem; margin-bottom: 25px;">Send a Message</h3>
        
        <?php if(isset($error) && !empty($error)): ?>
            <div class="msg error"><?= $error ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="form-group">
                <label for="name">Your Name</label>
                <input type="text" id="name" name="name" required placeholder="Full Name" value="<?= isset($_SESSION['first_name']) ? htmlspecialchars($_SESSION['first_name'] . ' ' . $_SESSION['last_name']) : '' ?>">
            </div>
            <div class="form-group">
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email" required placeholder="Enter your email">
            </div>
            <div class="form-group">
                <label for="subject">Subject</label>
                <input type="text" id="subject" name="subject" required placeholder="Subject">
            </div>
            <div class="form-group">
                <label for="message">Message</label>
                <textarea id="message" name="message" required placeholder="Your message..."></textarea>
            </div>
            <button type="submit" class="btn-primary" style="width: 100%; border:none; cursor:pointer;">Send Message</button>
        </form>

        <?php if(isset($success)): ?>
            <p class="text-green-400"><?= $success ?></p>
        <?php endif; ?>
    </div>
</main>

<?php require_once 'footer.php'; ?>
