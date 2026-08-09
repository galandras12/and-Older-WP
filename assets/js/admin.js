(function(){
    document.addEventListener('DOMContentLoaded', function(){
        document.querySelectorAll('.and-order-card').forEach(function(card, index){
            card.style.animationDelay = (index * 45) + 'ms';
            card.classList.add('and-order-card-ready');
        });
    });
}());
