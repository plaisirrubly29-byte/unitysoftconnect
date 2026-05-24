<?php
$path_prefix = '../';
$page_title = 'Contact | UnitySoftConnect';
include $path_prefix . 'includes/header.php';
?>

<style>
    .contact-container {
        max-width: 800px;
        margin: 2rem auto;
        padding: 2rem;
        background: white;
        border-radius: 1rem;
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
    }

    .contact-header {
        text-align: center;
        margin-bottom: 2rem;
    }

    .contact-header h1 {
        font-family: 'Space Grotesk', sans-serif;
        font-weight: 700;
        font-size: 2.5rem;
        color: #111827;
        margin-bottom: 1rem;
    }

    .contact-header p {
        font-size: 1.1rem;
        color: #6b7280;
        max-width: 600px;
        margin: 0 auto;
    }

    .contact-info {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 2rem;
        margin-bottom: 3rem;
    }

    .info-card {
        background: #f9fafb;
        border-radius: 0.75rem;
        padding: 1.5rem;
        text-align: center;
        transition: all 0.3s ease;
    }

    .info-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
    }

    .info-icon {
        width: 60px;
        height: 60px;
        background: linear-gradient(135deg, #6366f1, #8b5cf6);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 1rem;
        color: white;
        font-size: 1.5rem;
    }

    .info-card h3 {
        font-size: 1.25rem;
        font-weight: 600;
        color: #111827;
        margin-bottom: 0.5rem;
    }

    .info-card p {
        color: #6b7280;
        margin: 0;
    }

    .contact-form .form-group {
        margin-bottom: 1.5rem;
    }

    .contact-form label {
        display: block;
        margin-bottom: 0.5rem;
        font-weight: 500;
        color: #374151;
    }

    .contact-form input,
    .contact-form textarea,
    .contact-form select {
        width: 100%;
        padding: 0.75rem;
        border: 2px solid #e5e7eb;
        border-radius: 0.5rem;
        font-size: 1rem;
        transition: all 0.3s ease;
    }

    .contact-form input:focus,
    .contact-form textarea:focus,
    .contact-form select:focus {
        outline: none;
        border-color: #6366f1;
        box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
    }

    .contact-form textarea {
        min-height: 150px;
        resize: vertical;
    }

    .btn-contact {
        width: 100%;
        padding: 1rem;
        background: linear-gradient(135deg, #6366f1, #8b5cf6);
        color: white;
        border: none;
        border-radius: 0.5rem;
        font-weight: 600;
        font-size: 1rem;
        cursor: pointer;
        transition: all 0.3s ease;
    }

    .btn-contact:hover {
        transform: translateY(-2px);
        box-shadow: 0 10px 15px -3px rgba(99, 102, 241, 0.3);
    }

    .map-container {
        height: 300px;
        border-radius: 0.75rem;
        overflow: hidden;
        margin-top: 2rem;
        background: #f3f4f6;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #6b7280;
    }

    @media (max-width: 768px) {
        .contact-container {
            margin: 1rem;
            padding: 1.5rem;
        }
        
        .contact-header h1 {
            font-size: 2rem;
        }
        
        .contact-info {
            grid-template-columns: 1fr;
        }
    }
</style>

<div class="container py-5 mt-5">
    <div class="contact-container">
        <div class="contact-header">
            <h1>Contactez-nous</h1>
            <p>Notre équipe est prête à vous aider. Remplissez le formulaire ci-dessous et nous vous répondrons dans les plus brefs délais.</p>
        </div>

        <div class="contact-info">
            <div class="info-card">
                <div class="info-icon">
                    <i class="fas fa-map-marker-alt"></i>
                </div>
                <h3>Adresse</h3>
                <p>9, Imp Doyen, Rue Bercy,<br>Av. Maïs Gate 5, Tabarre,<br>Ouest, Haïti</p>
            </div>
            
            <div class="info-card">
                <div class="info-icon">
                    <i class="fas fa-phone"></i>
                </div>
                <h3>Téléphone</h3>
                <p>+509 41 30 07 27</p>
            </div>
            
            <div class="info-card">
                <div class="info-icon">
                    <i class="fas fa-envelope"></i>
                </div>
                <h3>Email</h3>
                <p>adminunitysc@gmail.com</p>
            </div>
        </div>

        <form class="contact-form">
            <div class="row">
                <div class="col-md-6">
                    <div class="form-group">
                        <label for="name">Nom complet</label>
                        <input type="text" id="name" name="name" required placeholder="Votre nom">
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" required placeholder="votre@email.com">
                    </div>
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-6">
                    <div class="form-group">
                        <label for="phone">Téléphone</label>
                        <input type="tel" id="phone" name="phone" placeholder="+509 XX XX XX XX">
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label for="subject">Sujet</label>
                        <select id="subject" name="subject" required>
                            <option value="">Sélectionnez un sujet</option>
                            <option value="devis">Demande de devis</option>
                            <option value="support">Support technique</option>
                            <option value="partenariat">Proposition de partenariat</option>
                            <option value="recrutement">Recrutement</option>
                            <option value="autre">Autre</option>
                        </select>
                    </div>
                </div>
            </div>
            
            <div class="form-group">
                <label for="message">Message</label>
                <textarea id="message" name="message" required placeholder="Votre message..."></textarea>
            </div>
            
            <button type="submit" class="btn-contact">
                <i class="fas fa-paper-plane me-2"></i>Envoyer le message
            </button>
        </form>

        <div class="map-container">
            <div class="text-center">
                <i class="fas fa-map-marked-alt fa-3x mb-3"></i>
                <p class="mb-0">Carte interactive<br><small>(Intégration Google Maps à venir)</small></p>
            </div>
        </div>
    </div>
</div>

<script>
    document.querySelector('.contact-form').addEventListener('submit', function(e) {
        e.preventDefault();
        alert('Merci pour votre message ! Nous vous répondrons dans les plus brefs délais.');
        this.reset();
    });
</script>

<?php include $path_prefix . 'includes/footer.php'; ?>