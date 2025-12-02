```php
.star i {
            font-size: 3em;
            color: #222;
            text-shadow: 0 0 5px rgba(0,0,0,0.3);
            position: relative;
        }
        .star i.fas.fa-star::before {
            content: "\26BD"; /* ⚽ balón de futbol */
            color: #222;
            text-shadow: 0 0 5px rgba(0,0,0,0.3);
            position: absolute;
            left: 50%;
            top: 50%;
            transform: translate(-50%, -50%);
            font-size: 1em;
        }
        .star i.fas.fa-star {
            color: transparent !important;
            text-shadow: none !important;
        }
```