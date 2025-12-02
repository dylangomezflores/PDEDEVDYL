<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>¡PASAR A RH! 🚀</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background: linear-gradient(45deg, #000428, #004e92, #009ffd, #00d2ff);
            background-size: 400% 400%;
            animation: gradientShift 3s ease infinite;
            overflow: hidden;
            font-family: 'Arial', sans-serif;
            height: 100vh;
            position: relative;
        }

        @keyframes gradientShift {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }

        .stars {
            position: absolute;
            width: 100%;
            height: 100%;
            background: transparent;
            z-index: 1;
        }

        .star {
            position: absolute;
            background: white;
            border-radius: 50%;
            animation: twinkle 2s infinite;
        }

        @keyframes twinkle {
            0%, 100% { opacity: 0.3; transform: scale(1); }
            50% { opacity: 1; transform: scale(1.2); }
        }

        .main-container {
            position: relative;
            z-index: 10;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            height: 100vh;
            text-align: center;
        }

        .title {
            font-size: 8rem;
            font-weight: bold;
            color: #fff;
            text-shadow: 
                0 0 10px #ff0080,
                0 0 20px #ff0080,
                0 0 30px #ff0080,
                0 0 40px #ff0080,
                0 0 50px #ff0080;
            animation: pulse 2s infinite, rainbow 3s infinite;
            margin-bottom: 2rem;
            transform: perspective(500px) rotateX(15deg);
        }

        @keyframes pulse {
            0%, 100% { transform: perspective(500px) rotateX(15deg) scale(1); }
            50% { transform: perspective(500px) rotateX(15deg) scale(1.1); }
        }

        @keyframes rainbow {
            0% { color: #ff0080; text-shadow: 0 0 50px #ff0080; }
            16% { color: #ff8000; text-shadow: 0 0 50px #ff8000; }
            33% { color: #ffff00; text-shadow: 0 0 50px #ffff00; }
            50% { color: #80ff00; text-shadow: 0 0 50px #80ff00; }
            66% { color: #00ff80; text-shadow: 0 0 50px #00ff80; }
            83% { color: #0080ff; text-shadow: 0 0 50px #0080ff; }
            100% { color: #ff0080; text-shadow: 0 0 50px #ff0080; }
        }

        .id-display {
            font-size: 3rem;
            color: #00ffff;
            text-shadow: 0 0 20px #00ffff;
            animation: glow 1.5s infinite alternate;
            margin-bottom: 3rem;
            border: 3px solid #00ffff;
            padding: 1rem 2rem;
            border-radius: 20px;
            background: rgba(0, 255, 255, 0.1);
            backdrop-filter: blur(10px);
        }

        @keyframes glow {
            from { box-shadow: 0 0 20px #00ffff; }
            to { box-shadow: 0 0 40px #00ffff, 0 0 60px #00ffff; }
        }

        .laser {
            position: absolute;
            height: 4px;
            background: linear-gradient(90deg, transparent, #ff0080, transparent);
            animation: laser 2s infinite;
            z-index: 5;
        }

        @keyframes laser {
            0% { width: 0; left: 0; }
            50% { width: 100%; left: 0; }
            100% { width: 0; left: 100%; }
        }

        .explosion {
            position: absolute;
            width: 100px;
            height: 100px;
            border-radius: 50%;
            animation: explode 1s infinite;
            z-index: 8;
        }

        @keyframes explode {
            0% {
                transform: scale(0);
                background: radial-gradient(circle, #ffff00, #ff8000, #ff0000);
                opacity: 1;
            }
            50% {
                transform: scale(1.5);
                background: radial-gradient(circle, #ff0000, #ff8000, transparent);
                opacity: 0.8;
            }
            100% {
                transform: scale(3);
                background: radial-gradient(circle, transparent, transparent, transparent);
                opacity: 0;
            }
        }

        .particle {
            position: absolute;
            width: 4px;
            height: 4px;
            background: #fff;
            border-radius: 50%;
            animation: float 4s infinite;
            z-index: 3;
        }

        @keyframes float {
            0%, 100% { transform: translateY(0) rotate(0deg); opacity: 1; }
            50% { transform: translateY(-100px) rotate(180deg); opacity: 0.5; }
        }

        .lightning {
            position: absolute;
            width: 2px;
            height: 100vh;
            background: linear-gradient(to bottom, #ffffff, #00ffff, #ffffff);
            animation: lightning 0.1s infinite;
            z-index: 6;
        }

        @keyframes lightning {
            0%, 90%, 100% { opacity: 0; }
            5%, 85% { opacity: 1; }
        }

        .button {
            padding: 1.5rem 3rem;
            font-size: 2rem;
            background: linear-gradient(45deg, #ff0080, #00ffff);
            border: none;
            border-radius: 50px;
            color: white;
            font-weight: bold;
            cursor: pointer;
            animation: buttonPulse 2s infinite;
            text-transform: uppercase;
            letter-spacing: 2px;
            box-shadow: 0 0 30px rgba(255, 0, 128, 0.5);
            transition: all 0.3s ease;
        }

        @keyframes buttonPulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.05); }
        }

        .button:hover {
            transform: scale(1.1);
            box-shadow: 0 0 50px rgba(255, 0, 128, 0.8);
        }

        .firework {
            position: absolute;
            width: 6px;
            height: 6px;
            border-radius: 50%;
            animation: firework 2s infinite;
            z-index: 7;
        }

        @keyframes firework {
            0% {
                transform: scale(0) rotate(0deg);
                opacity: 1;
            }
            50% {
                transform: scale(2) rotate(180deg);
                opacity: 0.8;
            }
            100% {
                transform: scale(4) rotate(360deg);
                opacity: 0;
            }
        }

        .matrix-rain {
            position: absolute;
            color: #00ff00;
            font-family: 'Courier New', monospace;
            font-size: 1rem;
            animation: matrixFall 3s linear infinite;
            z-index: 2;
        }

        @keyframes matrixFall {
            0% { transform: translateY(-100vh); opacity: 1; }
            100% { transform: translateY(100vh); opacity: 0; }
        }

        @media (max-width: 768px) {
            .title { font-size: 4rem; }
            .id-display { font-size: 2rem; }
            .button { font-size: 1.5rem; padding: 1rem 2rem; }
        }
    </style>
</head>
<body>
    <div class="stars" id="stars"></div>
    
    <div class="main-container">
        <div class="id-display" id="alerta-info"></div>
        <h1 class="title">FAVOR DE PASAR A RH</h1>
        <div class="id-display">ID: 0072</div>
        <div class="id-display" id="fecha-info"></div>
        <div class="id-display" id="cita-info"></div>
    </div>

    <canvas id="particleCanvas"></canvas>

    <script>
        // --- EFECTOS DE ALERTA ---
        // Parpadeo de fondo rojo intenso
        function alertaFondo() {
            let alerta = false;
            setInterval(() => {
                if (!alerta) {
                    document.body.style.transition = 'background 0.2s';
                    document.body.style.background = 'linear-gradient(45deg, #ff0000, #ff8000, #ff0000, #ff8000)';
                } else {
                    document.body.style.background = '';
                }
                alerta = !alerta;
            }, 400);
        }

        // Vibración de la pantalla (simulada)
        function vibrarPantalla() {
            setInterval(() => {
                document.body.style.transform = 'translate(' + (Math.random() * 8 - 4) + 'px, ' + (Math.random() * 8 - 4) + 'px)';
                setTimeout(() => {
                    document.body.style.transform = '';
                }, 80);
            }, 200);
        }

        // Sonido de alerta fuerte
        function playAlertaSound() {
            try {
                const ctx = new (window.AudioContext || window.webkitAudioContext)();
                const o = ctx.createOscillator();
                const g = ctx.createGain();
                o.type = 'square';
                o.frequency.value = 880;
                o.connect(g);
                g.connect(ctx.destination);
                g.gain.value = 0.2;
                o.start();
                setTimeout(() => {
                    o.frequency.value = 440;
                }, 120);
                setTimeout(() => {
                    o.stop();
                    ctx.close();
                }, 300);
            } catch (e) {}
        }

        // Flash de pantalla
        function flashPantalla() {
            const flash = document.createElement('div');
            flash.style.position = 'fixed';
            flash.style.top = '0';
            flash.style.left = '0';
            flash.style.width = '100vw';
            flash.style.height = '100vh';
            flash.style.background = 'rgba(255,0,0,0.5)';
            flash.style.zIndex = '9999';
            flash.style.pointerEvents = 'none';
            document.body.appendChild(flash);
            setTimeout(() => { flash.remove(); }, 120);
        }

        // Lanzar efectos de alerta periódicamente
        function iniciarAlertaVisual() {
            alertaFondo();
            vibrarPantalla();
            setInterval(() => {
                flashPantalla();
                playAlertaSound();
            }, 1200);
        }

        // Mensaje de alerta
        document.getElementById('alerta-info').innerHTML = '<span style="color:#fff;background:#ff0000;padding:0.5em 1em;border-radius:10px;font-size:2rem;font-weight:bold;box-shadow:0 0 20px #ff0000;">¡ALERTA IMPORTANTE!</span>';

        // Iniciar efectos de alerta
        iniciarAlertaVisual();

        // Función para obtener el próximo día hábil
        function getProximoDiaHabil(fecha) {
            let proximo = new Date(fecha);
            proximo.setDate(proximo.getDate() + 1);
            // Si es viernes, sumar 3 días (al lunes)
            if (fecha.getDay() === 5) {
                proximo.setDate(proximo.getDate() + 2);
            }
            // Si es sábado, sumar 2 días (al lunes)
            if (fecha.getDay() === 6) {
                proximo.setDate(proximo.getDate() + 1);
            }
            return proximo;
        }

        // Mostrar solo la cita con día y hora random
        function mostrarCita() {
            const hoy = new Date();
            const proximo = getProximoDiaHabil(hoy);
            // Formato: dia 07 de julio 2025
            const dia = proximo.getDate().toString().padStart(2, '0');
            const meses = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
            const mes = meses[proximo.getMonth()];
            const anio = proximo.getFullYear();
            // Hora random entre 8:00 y 17:30
            const hora = Math.floor(Math.random() * 10) + 7; // 8 a 17
            const minutos = Math.random() < 0.5 ? '00' : '30';
            const horaStr = hora.toString().padStart(2, '0') + ':' + minutos;
            document.getElementById('cita-info').innerHTML = `Cita: ${dia} de ${mes} del ${anio} <br>Hora: ${horaStr}`;
        }

        mostrarCita();
        // Crear estrellas
        function createStars() {
            const starsContainer = document.getElementById('stars');
            for (let i = 0; i < 200; i++) {
                const star = document.createElement('div');
                star.className = 'star';
                star.style.left = Math.random() * 100 + '%';
                star.style.top = Math.random() * 100 + '%';
                star.style.width = Math.random() * 3 + 1 + 'px';
                star.style.height = star.style.width;
                star.style.animationDelay = Math.random() * 2 + 's';
                starsContainer.appendChild(star);
            }
        }

        // Crear láseres
        function createLaser() {
            const laser = document.createElement('div');
            laser.className = 'laser';
            laser.style.top = Math.random() * 100 + '%';
            laser.style.animationDelay = Math.random() * 2 + 's';
            document.body.appendChild(laser);
            
            setTimeout(() => {
                laser.remove();
            }, 2000);
        }

        // Crear explosiones
        function createExplosion() {
            const explosion = document.createElement('div');
            explosion.className = 'explosion';
            explosion.style.left = Math.random() * 100 + '%';
            explosion.style.top = Math.random() * 100 + '%';
            explosion.style.animationDelay = Math.random() * 1 + 's';
            document.body.appendChild(explosion);
            
            setTimeout(() => {
                explosion.remove();
            }, 1000);
        }

        // Crear partículas
        function createParticle() {
            const particle = document.createElement('div');
            particle.className = 'particle';
            particle.style.left = Math.random() * 100 + '%';
            particle.style.top = Math.random() * 100 + '%';
            particle.style.animationDelay = Math.random() * 4 + 's';
            particle.style.background = `hsl(${Math.random() * 360}, 100%, 50%)`;
            document.body.appendChild(particle);
            
            setTimeout(() => {
                particle.remove();
            }, 4000);
        }

        // Crear rayos
        function createLightning() {
            const lightning = document.createElement('div');
            lightning.className = 'lightning';
            lightning.style.left = Math.random() * 100 + '%';
            lightning.style.animationDelay = Math.random() * 0.1 + 's';
            document.body.appendChild(lightning);
            
            setTimeout(() => {
                lightning.remove();
            }, 500);
        }

        // Crear fuegos artificiales
        function createFirework() {
            const firework = document.createElement('div');
            firework.className = 'firework';
            firework.style.left = Math.random() * 100 + '%';
            firework.style.top = Math.random() * 100 + '%';
            firework.style.background = `hsl(${Math.random() * 360}, 100%, 50%)`;
            firework.style.animationDelay = Math.random() * 2 + 's';
            document.body.appendChild(firework);
            
            setTimeout(() => {
                firework.remove();
            }, 2000);
        }

        // Crear lluvia matrix
        function createMatrixRain() {
            const chars = '01アイウエオカキクケコサシスセソタチツテトナニヌネノハヒフヘホマミムメモヤユヨラリルレロワヲン';
            const rain = document.createElement('div');
            rain.className = 'matrix-rain';
            rain.style.left = Math.random() * 100 + '%';
            rain.textContent = chars[Math.floor(Math.random() * chars.length)];
            rain.style.animationDelay = Math.random() * 3 + 's';
            document.body.appendChild(rain);
            
            setTimeout(() => {
                rain.remove();
            }, 3000);
        }

        // Mega explosión al hacer clic
        function createMegaExplosion() {
            for (let i = 0; i < 20; i++) {
                setTimeout(() => {
                    createExplosion();
                    createFirework();
                    createLightning();
                }, i * 100);
            }
        }

        // Canvas para partículas avanzadas
        const canvas = document.getElementById('particleCanvas');
        const ctx = canvas.getContext('2d');
        canvas.width = window.innerWidth;
        canvas.height = window.innerHeight;
        canvas.style.position = 'absolute';
        canvas.style.top = '0';
        canvas.style.left = '0';
        canvas.style.zIndex = '4';
        canvas.style.pointerEvents = 'none';

        const particles = [];

        class Particle {
            constructor() {
                this.x = Math.random() * canvas.width;
                this.y = Math.random() * canvas.height;
                this.vx = (Math.random() - 0.5) * 2;
                this.vy = (Math.random() - 0.5) * 2;
                this.size = Math.random() * 3 + 1;
                this.color = `hsl(${Math.random() * 360}, 100%, 50%)`;
                this.life = 1;
                this.decay = Math.random() * 0.02 + 0.005;
            }

            update() {
                this.x += this.vx;
                this.y += this.vy;
                this.life -= this.decay;
                
                if (this.x < 0 || this.x > canvas.width) this.vx *= -1;
                if (this.y < 0 || this.y > canvas.height) this.vy *= -1;
            }

            draw() {
                ctx.save();
                ctx.globalAlpha = this.life;
                ctx.fillStyle = this.color;
                ctx.beginPath();
                ctx.arc(this.x, this.y, this.size, 0, Math.PI * 2);
                ctx.fill();
                ctx.restore();
            }
        }

        function animateParticles() {
            ctx.clearRect(0, 0, canvas.width, canvas.height);
            
            // Agregar nuevas partículas
            if (particles.length < 100) {
                particles.push(new Particle());
            }
            
            // Actualizar y dibujar partículas
            for (let i = particles.length - 1; i >= 0; i--) {
                particles[i].update();
                particles[i].draw();
                
                if (particles[i].life <= 0) {
                    particles.splice(i, 1);
                }
            }
            
            requestAnimationFrame(animateParticles);
        }

        // Inicializar todo
        createStars();
        animateParticles();
        createMegaExplosion(); // Mega explosión al iniciar

        // Efectos continuos
        setInterval(createLaser, 1500);
        setInterval(createExplosion, 2000);
        setInterval(createParticle, 300);
        setInterval(createLightning, 3000);
        setInterval(createFirework, 1000);
        setInterval(createMatrixRain, 200);

        // Redimensionar canvas
        window.addEventListener('resize', () => {
            canvas.width = window.innerWidth;
            canvas.height = window.innerHeight;
        });

        // Efectos al mover el mouse
        document.addEventListener('mousemove', (e) => {
            if (Math.random() < 0.1) {
                const particle = document.createElement('div');
                particle.className = 'particle';
                particle.style.left = e.clientX + 'px';
                particle.style.top = e.clientY + 'px';
                particle.style.background = `hsl(${Math.random() * 360}, 100%, 50%)`;
                document.body.appendChild(particle);
                
                setTimeout(() => {
                    particle.remove();
                }, 4000);
            }
        });

        // Sonido de explosión (opcional)
        function playExplosionSound() {
            const audioContext = new (window.AudioContext || window.webkitAudioContext)();
            const oscillator = audioContext.createOscillator();
            const gainNode = audioContext.createGain();
            
            oscillator.connect(gainNode);
            gainNode.connect(audioContext.destination);
            
            oscillator.frequency.setValueAtTime(100, audioContext.currentTime);
            oscillator.frequency.exponentialRampToValueAtTime(0.01, audioContext.currentTime + 0.5);
            
            gainNode.gain.setValueAtTime(0.3, audioContext.currentTime);
            gainNode.gain.exponentialRampToValueAtTime(0.01, audioContext.currentTime + 0.5);
            
            oscillator.start(audioContext.currentTime);
            oscillator.stop(audioContext.currentTime + 0.5);
        }

        // Agregar sonido al botón
        document.querySelector('.button').addEventListener('click', () => {
            try {
                playExplosionSound();
            } catch (e) {
                console.log('Audio no disponible');
            }
        });
    </script>
</body>
</html>