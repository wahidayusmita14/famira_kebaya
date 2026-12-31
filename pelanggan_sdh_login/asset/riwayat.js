/* FILTER STATUS */

const filterButtons = document.querySelectorAll('.filter-btn');
const bookingCards = document.querySelectorAll('.booking-card');
const emptyState = document.getElementById('empty-state');

filterButtons.forEach(button => {

    button.addEventListener('click', function() {

        filterButtons.forEach(btn => {
            btn.classList.remove('active');
        });

        this.classList.add('active');

        const filter = this.dataset.filter;
        let jumlahTampil = 0;

        bookingCards.forEach(card => {

            const cocok =
                filter === 'semua' ||
                card.dataset.status === filter;

            card.style.display = cocok ? 'block' : 'none';

            if (cocok) {
                jumlahTampil++;
            }
        });

        if (emptyState) {
            emptyState.classList.toggle(
                'show',
                jumlahTampil === 0
            );
        }

    });

});
