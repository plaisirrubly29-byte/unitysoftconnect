document.addEventListener('DOMContentLoaded', function() {
    const portfolioData = [
        {
            title: "Campagne Publicitaire Nike",
            category: "video",
            client: "Nike",
            image: "https://images.unsplash.com/photo-1536240478700-b869070f9279?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80",
            year: "2023"
        },
        {
            title: "Album Hip-Hop Flow",
            category: "audio",
            client: "Universal Music",
            image: "https://images.unsplash.com/photo-1511379938547-c1f69419868d?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80",
            year: "2022"
        },
        {
            title: "Collection Été",
            category: "photo",
            client: "Vogue",
            image: "https://images.unsplash.com/photo-1516035069371-29a1b244cc32?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80",
            year: "2023"
        },
        {
            title: "Documentaire Nature",
            category: "video",
            client: "NatGeo",
            image: "https://images.unsplash.com/photo-1506157786151-b8491531f063?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80",
            year: "2023"
        },
        {
            title: "Podcast TechTalk",
            category: "audio",
            client: "Spotify",
            image: "https://images.unsplash.com/photo-1478737270239-2f02b77ac6d5?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80",
            year: "2023"
        }
    ];
    
    const portfolioGrid = document.querySelector('.portfolio-grid');
    const filterButtons = document.querySelectorAll('.filter-btn');
    
    // Load portfolio items
    function loadPortfolioItems(filter = 'all') {
        portfolioGrid.innerHTML = '';
        
        const filteredItems = filter === 'all' 
            ? portfolioData 
            : portfolioData.filter(item => item.category === filter);
        
        filteredItems.forEach(item => {
            const portfolioItem = document.createElement('div');
            portfolioItem.className = `portfolio-item wow fadeInUp ${item.category}`;
            portfolioItem.innerHTML = `
                <img src="${item.image}" alt="${item.title}">
                <div class="portfolio-overlay">
                    <div class="overlay-content">
                        <h3>${item.title}</h3>
                        <p class="client">${item.client}</p>
                        <p class="year">${item.year}</p>
                        <a href="#" class="view-btn">Voir le projet</a>
                    </div>
                </div>
            `;
            portfolioGrid.appendChild(portfolioItem);
        });
    }
    
    // Initial load
    loadPortfolioItems();
    
    // Filter buttons
    filterButtons.forEach(button => {
        button.addEventListener('click', function() {
            // Update active button
            filterButtons.forEach(btn => btn.classList.remove('active'));
            this.classList.add('active');
            
            // Filter items
            const filter = this.dataset.filter;
            loadPortfolioItems(filter);
        });
    });
});