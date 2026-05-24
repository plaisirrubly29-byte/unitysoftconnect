document.addEventListener('DOMContentLoaded', function() {
    // Mise à jour de l'heure en temps réel
    function updateTime() {
        const now = new Date();
        const timeString = now.toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' });
        const timeElement = document.getElementById('current-time');
        if (timeElement) {
            timeElement.textContent = timeString;
        }
    }
    
    // Mettre à jour l'heure toutes les minutes
    setInterval(updateTime, 60000);
    updateTime(); // Mettre à jour immédiatement
    
    // Initialiser les graphiques
    initCharts();
    
    // Ajouter des animations aux éléments de données
    animateDataElements();
    
    // Ajouter des effets interactifs
    addInteractiveEffects();
});

// Initialiser les graphiques Chart.js
function initCharts() {
    // Graphique des tendances mensuelles
    const trendCtx = document.getElementById('trendChart');
    if (trendCtx && typeof monthlyTrends !== 'undefined') {
        const months = monthlyTrends.map(item => item.month);
        const patients = monthlyTrends.map(item => item.patients);
        const revenues = monthlyTrends.map(item => item.revenue);
        
        new Chart(trendCtx, {
            type: 'line',
            data: {
                labels: months,
                datasets: [
                    {
                        label: 'Patients',
                        data: patients,
                        borderColor: '#007bff',
                        backgroundColor: 'rgba(0, 123, 255, 0.1)',
                        borderWidth: 4,
                        tension: 0.4,
                        fill: true,
                        pointBackgroundColor: '#fff',
                        pointBorderColor: '#007bff',
                        pointRadius: 5,
                        pointHoverRadius: 7
                    },
                    {
                        label: 'Revenus (€)',
                        data: revenues,
                        borderColor: '#28a745',
                        backgroundColor: 'rgba(40, 167, 69, 0.1)',
                        borderWidth: 4,
                        tension: 0.4,
                        fill: true,
                        yAxisID: 'y1',
                        pointBackgroundColor: '#fff',
                        pointBorderColor: '#28a745',
                        pointRadius: 5,
                        pointHoverRadius: 7
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top',
                        labels: {
                            font: {
                                size: 14,
                                family: "'Segoe UI', Tahoma, Geneva, Verdana, sans-serif"
                            },
                            usePointStyle: true,
                            padding: 20
                        }
                    },
                    tooltip: {
                        mode: 'index',
                        intersect: false,
                        backgroundColor: 'rgba(255, 255, 255, 0.9)',
                        titleColor: '#495057',
                        bodyColor: '#495057',
                        borderColor: '#dee2e6',
                        borderWidth: 1,
                        padding: 12,
                        cornerRadius: 8,
                        displayColors: true
                    }
                },
                scales: {
                    y: {
                        type: 'linear',
                        display: true,
                        position: 'left',
                        grid: {
                            color: 'rgba(0, 0, 0, 0.05)',
                            drawBorder: false
                        },
                        ticks: {
                            font: {
                                size: 12
                            }
                        }
                    },
                    y1: {
                        type: 'linear',
                        display: true,
                        position: 'right',
                        grid: {
                            drawOnChartArea: false,
                        },
                        ticks: {
                            font: {
                                size: 12
                            }
                        }
                    },
                    x: {
                        grid: {
                            color: 'rgba(0, 0, 0, 0.05)',
                            drawBorder: false
                        },
                        ticks: {
                            font: {
                                size: 12
                            }
                        }
                    }
                },
                animations: {
                    tension: {
                        duration: 1500,
                        easing: 'easeInOutQuart'
                    },
                    colors: {
                        type: 'color',
                        duration: 1500
                    }
                },
                interaction: {
                    mode: 'nearest',
                    axis: 'x',
                    intersect: false
                }
            }
        });
    }
    
    // Graphique de performance par département
    const deptCtx = document.getElementById('departmentChart');
    if (deptCtx && typeof departmentPerformance !== 'undefined') {
        const departments = departmentPerformance.map(item => item.department);
        const performances = departmentPerformance.map(item => item.performance);
        const colors = departmentPerformance.map(item => item.color || '#007bff');
        
        new Chart(deptCtx, {
            type: 'bar',
            data: {
                labels: departments,
                datasets: [{
                    label: 'Performance (%)',
                    data: performances,
                    backgroundColor: colors,
                    borderColor: colors.map(color => color.replace(')', ', 0.8)').replace('rgb', 'rgba')),
                    borderWidth: 1,
                    borderRadius: 10,
                    borderSkipped: false,
                    barPercentage: 0.7,
                    categoryPercentage: 0.8
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        backgroundColor: 'rgba(255, 255, 255, 0.9)',
                        titleColor: '#495057',
                        bodyColor: '#495057',
                        borderColor: '#dee2e6',
                        borderWidth: 1,
                        padding: 12,
                        cornerRadius: 8,
                        callbacks: {
                            label: function(context) {
                                return `${context.dataset.label}: ${context.parsed.y}%`;
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        max: 100,
                        grid: {
                            color: 'rgba(0, 0, 0, 0.05)',
                            drawBorder: false
                        },
                        ticks: {
                            font: {
                                size: 12
                            },
                            callback: function(value) {
                                return value + '%';
                            }
                        }
                    },
                    x: {
                        grid: {
                            display: false,
                            drawBorder: false
                        },
                        ticks: {
                            font: {
                                size: 12
                            }
                        }
                    }
                },
                animations: {
                    y: {
                        duration: 2000,
                        easing: 'easeInOutQuart'
                    },
                    bar: {
                        duration: 2000,
                        easing: 'easeInOutQuart'
                    }
                }
            }
        });
    }
}

// Animer les éléments de données
function animateDataElements() {
    // Animation pour les cartes de statistiques
    const statCards = document.querySelectorAll('.stat-card');
    statCards.forEach((card, index) => {
        // Ajouter un délai pour chaque carte
        setTimeout(() => {
            card.style.opacity = '0';
            card.style.transform = 'translateY(30px)';
            
            // Animation d'entrée
            card.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
            card.style.opacity = '1';
            card.style.transform = 'translateY(0)';
        }, index * 200);
    });
    
    // Animation pour les valeurs numériques
    const valueElements = document.querySelectorAll('.value');
    valueElements.forEach(element => {
        const finalValue = parseInt(element.textContent);
        if (!isNaN(finalValue)) {
            animateValue(element, 0, finalValue, 2500);
        }
    });
}

// Fonction pour animer une valeur numérique
function animateValue(element, start, end, duration) {
    let startTimestamp = null;
    const step = (timestamp) => {
        if (!startTimestamp) startTimestamp = timestamp;
        const progress = Math.min((timestamp - startTimestamp) / duration, 1);
        const value = Math.floor(progress * (end - start) + start);
        element.textContent = value;
        if (progress < 1) {
            window.requestAnimationFrame(step);
        }
    };
    window.requestAnimationFrame(step);
}

// Fonction pour mettre à jour les données en temps réel
function updateData() {
    // Cette fonction pourrait être appelée périodiquement pour mettre à jour les données
    // Par exemple, via une requête AJAX vers l'API
    console.log('Mise à jour des données...');
    
    // Exemple de mise à jour d'une valeur
    const randomStatCard = document.querySelector('.stat-card .value');
    if (randomStatCard) {
        const currentValue = parseInt(randomStatCard.textContent);
        const newValue = currentValue + Math.floor(Math.random() * 5);
        animateValue(randomStatCard, currentValue, newValue, 1000);
    }
}

// Ajouter des effets interactifs
function addInteractiveEffects() {
    // Effet de survol pour les cartes
    const cards = document.querySelectorAll('.dashboard-card, .stat-card, .shortcut-card');
    cards.forEach(card => {
        card.addEventListener('mouseenter', function() {
            this.style.transform = this.style.transform.replace('translateY(0px)', 'translateY(-5px)') || 'translateY(-5px)';
        });
        
        card.addEventListener('mouseleave', function() {
            this.style.transform = this.style.transform.replace('translateY(-5px)', 'translateY(0px)') || 'translateY(0px)';
        });
    });
    
    // Effet pour les boutons
    const buttons = document.querySelectorAll('.btn');
    buttons.forEach(button => {
        button.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-3px)';
        });
        
        button.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0px)';
        });
        
        button.addEventListener('mousedown', function() {
            this.style.transform = 'translateY(1px)';
        });
    });
}

// Mettre à jour les données toutes les 30 secondes
// setInterval(updateData, 30000);