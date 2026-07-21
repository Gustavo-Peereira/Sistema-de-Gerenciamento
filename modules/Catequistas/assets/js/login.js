/**
 * Script de Login - Sistema de Catequistas
 */

// Alternar visualização de senha
document.addEventListener('DOMContentLoaded', function() {
    const togglePassword = document.getElementById('togglePassword');
    const senhaInput = document.getElementById('senha');
    const loginForm = document.getElementById('loginForm');

    // Toggle senha
    if (togglePassword) {
        togglePassword.addEventListener('click', function() {
            const type = senhaInput.getAttribute('type') === 'password' ? 'text' : 'password';
            senhaInput.setAttribute('type', type);
            
            const icon = this.querySelector('i');
            icon.classList.toggle('fa-eye');
            icon.classList.toggle('fa-eye-slash');
        });
    }

    // Tema fixo: Laranja Vibrante (Fogo do Espírito Santo 🔥)
    // Não há mais troca de temas, apenas o Tema 4 é usado

    // Validação e envio do formulário
    if (loginForm) {
        loginForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const usuario = document.getElementById('usuario').value.trim();
            const senha = document.getElementById('senha').value.trim();
            const mensagemErro = document.getElementById('mensagem-erro');

            // Validação básica
            if (usuario === '' || senha === '') {
                mostrarErro('Por favor, preencha todos os campos!');
                return;
            }

            // Envia formulário via AJAX
            const formData = new FormData(this);
            
            fetch('controllers/login_controller.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Login bem-sucedido
                    mensagemErro.style.display = 'none';
                    window.location.href = data.redirect;
                } else {
                    // Erro no login
                    mostrarErro(data.message);
                }
            })
            .catch(error => {
                mostrarErro('Erro ao processar login. Tente novamente.');
                console.error('Erro:', error);
            });
        });
    }

    function mostrarErro(mensagem) {
        const mensagemErro = document.getElementById('mensagem-erro');
        mensagemErro.textContent = mensagem;
        mensagemErro.style.display = 'block';
        
        // Efeito de shake no card
        document.querySelector('.login-card').style.animation = 'shake 0.5s ease';
        setTimeout(() => {
            document.querySelector('.login-card').style.animation = '';
        }, 500);
    }

    // Animação nos inputs
    const inputs = document.querySelectorAll('.input-icon input');
    inputs.forEach(input => {
        input.addEventListener('focus', function() {
            this.parentElement.style.transform = 'scale(1.02)';
        });
        
        input.addEventListener('blur', function() {
            this.parentElement.style.transform = 'scale(1)';
        });
    });
});

