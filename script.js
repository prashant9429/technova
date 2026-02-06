// Contact Form Validation and AJAX Submission
const contactForm = document.getElementById("contactForm");
if (contactForm) {
  contactForm.addEventListener("submit", function(e) {
    e.preventDefault();

    const name = document.getElementById("name").value;
    const email = document.getElementById("email").value;
    const message = document.getElementById("message").value;
    const response = document.getElementById("response");

    if (name === "" || email === "" || message === "") {
        if (response) {
          response.textContent = "Please fill out all fields.";
          response.style.color = "red";
        }
        return;
    }

    const formData = new FormData(this);

    fetch("contact.php", {
        method: "POST",
        body: formData
    })
    .then(res => res.text())
    .then(data => {
        if (response) {
          response.textContent = data;
          response.style.color = "green";
        }
        this.reset();
    })
    .catch(error => {
        if (response) {
          response.textContent = "Something went wrong. Please try again.";
          response.style.color = "red";
        }
    });
  });
}

const serviceCards = document.querySelectorAll('.service-card');
const modal = document.getElementById('serviceModal');
const modalTitle = document.getElementById('modalTitle');
const modalDescription = document.getElementById('modalDescription');

if (serviceCards && serviceCards.length && modal && modalTitle && modalDescription) {
  serviceCards.forEach(card => {
    card.addEventListener('click', () => {
      const title = card.getAttribute('data-title') || card.querySelector('h3')?.innerText || '';
      const description = card.getAttribute('data-description') || card.querySelector('p')?.innerText || '';
      modalTitle.textContent = title;
      modalDescription.textContent = description;
      modal.style.display = 'block';
    });
  });

  function closeModal() {
    modal.style.display = 'none';
  }

  // Close modal when clicking outside content
  window.addEventListener('click', function(event) {
    if (event.target === modal) closeModal();
  });
}

const toggle = document.getElementById('menu-toggle');
const navLinks = document.getElementById('nav-links');
if (toggle && navLinks) {
  toggle.addEventListener('click', () => {
    navLinks.classList.toggle('active');
  });
}
