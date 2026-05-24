// Accordion functionality
document.addEventListener('DOMContentLoaded', function() {
    const accordionItems = document.querySelectorAll('.accordion-item');
    
    accordionItems.forEach(item => {
        const header = item.querySelector('.accordion-header');
        
        header.addEventListener('click', () => {
            // Close all other items
            accordionItems.forEach(otherItem => {
                if (otherItem !== item) {
                    otherItem.classList.remove('active');
                    otherItem.querySelector('.accordion-content').style.maxHeight = null;
                }
            });
            
            // Toggle current item
            item.classList.toggle('active');
            const content = item.querySelector('.accordion-content');
            
            if (item.classList.contains('active')) {
                content.style.maxHeight = content.scrollHeight + 'px';
            } else {
                content.style.maxHeight = null;
            }
        });
    });
    
    // Equipment Slider
    if (document.querySelector('.equipment-slider')) {
        const equipmentData = [
            {
                name: "Caméra RED Komodo 6K",
                category: "Cinéma",
                image: "https://images.unsplash.com/photo-1589874443836-3b6831023774?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80",
                desc: "Pour une qualité cinéma professionnelle"
            },
            {
                name: "Micro Neumann U87",
                category: "Audio",
                image: "https://images.unsplash.com/photo-1520523839897-bd0b52f945a0?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80",
                desc: "Le standard professionnel pour le chant"
            },
            {
                name: "Studio Éclairage",
                category: "Lumière",
                image: "https://images.unsplash.com/photo-1527011046414-4781f1f94f8c?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80",
                desc: "Kit complet Aputure & Godox"
            },
            {
                name: "Drone DJI Mavic 3",
                category: "Aérien",
                image: "https://images.unsplash.com/photo-1473968512647-3e447244af8f?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80",
                desc: "Prises de vue aériennes 5.1K"
            }
        ];
        
        const slider = document.querySelector('.equipment-slider');
        
        equipmentData.forEach(item => {
            const card = document.createElement('div');
            card.className = 'equipment-card wow fadeInUp';
            card.innerHTML = `
                <div class="equipment-img">
                    <img src="${item.image}" alt="${item.name}">
                </div>
                <div class="equipment-info">
                    <span class="category">${item.category}</span>
                    <h3>${item.name}</h3>
                    <p>${item.desc}</p>
                </div>
            `;
            slider.appendChild(card);
        });
        
        // Initialize slick slider
        $('.equipment-slider').slick({
            dots: true,
            infinite: true,
            speed: 300,
            slidesToShow: 3,
            slidesToScroll: 1,
            responsive: [
                {
                    breakpoint: 1024,
                    settings: {
                        slidesToShow: 2
                    }
                },
                {
                    breakpoint: 600,
                    settings: {
                        slidesToShow: 1
                    }
                }
            ]
        });
    }
});