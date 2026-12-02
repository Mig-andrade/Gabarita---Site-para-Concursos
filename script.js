document.addEventListener("DOMContentLoaded", () => {
    const quizCard = document.getElementById("lpQuizCard");
    if (!quizCard) return; // Evita erros em outras páginas que usam o mesmo script.js

    const questoesDemo = [
        {
            materia: "Direito Constitucional",
            banca: "FGV • 2025",
            dificuldade: "Fácil",
            xp: 100,
            enunciado: "Segundo a Constituição Federal de 1988, são símbolos da República Federativa do Brasil:",
            alternativas: {
                A: "A bandeira, o hino, as armas e o selo nacionais.",
                B: "A bandeira, o brasão imperial, o hino e a moeda.",
                C: "Apenas a bandeira e o hino nacional.",
                D: "O hino, o selo, a faixa presidencial e o brasão."
            },
            correta: "A",
            comentario: "Art. 13, § 1º da CF/88: São símbolos da República Federativa do Brasil a bandeira, o hino, as armas e o selo nacionais."
        },
        {
            materia: "Direito Administrativo",
            banca: "Cebraspe • 2024",
            dificuldade: "Média",
            xp: 150,
            enunciado: "O atributo do ato administrativo pelo qual a Administração Pública pode executá-lo diretamente, sem necessidade de prévia autorização judicial, denomina-se:",
            alternativas: {
                A: "Presunção de legitimidade.",
                B: "Tipicidade.",
                C: "Autoexecutoriedade.",
                D: "Imperatividade."
            },
            correta: "C",
            comentario: "A autoexecutoriedade permite que a própria Administração execute suas decisões diretamente, sem precisar recorrer antes ao Poder Judiciário."
        },
        {
            materia: "Informática",
            banca: "VUNESP • 2025",
            dificuldade: "Fácil",
            xp: 100,
            enunciado: "No protocolo HTTPS, utilizado para navegação segura na web, a camada responsável pela criptografia dos dados transmitidos é o:",
            alternativas: {
                A: "FTP",
                B: "TLS/SSL",
                C: "DHCP",
                D: "POP3"
            },
            correta: "B",
            comentario: "O HTTPS utiliza o protocolo TLS (sucessor do SSL) para criptografar a comunicação entre o navegador e o servidor."
        },
        {
            materia: "Administração Pública",
            banca: "FGV • 2024",
            dificuldade: "Difícil",
            xp: 250,
            enunciado: "No ciclo orçamentário brasileiro, o instrumento que estabelece, de forma regionalizada, as diretrizes, objetivos e metas da administração pública para despesas de capital é o(a):",
            alternativas: {
                A: "Lei Orçamentária Anual (LOA).",
                B: "Lei de Diretrizes Orçamentárias (LDO).",
                C: "Plano Plurianual (PPA).",
                D: "Crédito Adicional Extraordinário."
            },
            correta: "C",
            comentario: "Conforme o art. 165, § 1º da CF/88, o PPA estabelece as diretrizes, objetivos e metas (DOM) de forma regionalizada para um período de 4 anos."
        }
    ];

    // Começa em uma questão aleatória a cada visita
    let indiceAtual = Math.floor(Math.random() * questoesDemo.length);
    let alternativaSelecionada = null;
    let jaRespondida = false;

    const elXpBadge = document.getElementById("lpXpBadge");
    const elEnunciado = document.getElementById("lpEnunciado");
    const elAlternativas = document.getElementById("lpAlternativas");
    const elFeedback = document.getElementById("lpFeedback");
    const btnResponder = document.getElementById("lpBtnResponder");
    const btnNext = document.getElementById("lpBtnNext");

    function carregarQuestao(index) {
        const q = questoesDemo[index];
        alternativaSelecionada = null;
        jaRespondida = false;

        elXpBadge.textContent = `⭐ +${q.xp} XP`;
        elXpBadge.classList.remove("ganhou");
        elEnunciado.textContent = q.enunciado;

        elFeedback.style.display = "none";
        elFeedback.className = "lp-quiz-feedback";
        btnResponder.disabled = false;

        elAlternativas.innerHTML = "";

        Object.entries(q.alternativas).forEach(([letra, texto]) => {
            const item = document.createElement("div");
            item.className = "lp-alt-item";
            item.dataset.letra = letra;
            item.innerHTML = `
                <div class="lp-alt-letter">${letra}</div>
                <div>${texto}</div>
            `;

            item.addEventListener("click", () => {
                if (jaRespondida) return;
                document.querySelectorAll(".lp-alt-item").forEach(el => el.classList.remove("selecionada"));
                item.classList.add("selecionada");
                alternativaSelecionada = letra;
            });

            elAlternativas.appendChild(item);
        });
    }

    btnResponder.addEventListener("click", () => {
        if (jaRespondida) return;

        if (!alternativaSelecionada) {
            elFeedback.style.display = "block";
            elFeedback.className = "lp-quiz-feedback erro";
            elFeedback.textContent = "Selecione uma alternativa antes de responder!";
            return;
        }

        jaRespondida = true;
        btnResponder.disabled = true;
        const q = questoesDemo[indiceAtual];
        const acertou = alternativaSelecionada === q.correta;

        document.querySelectorAll(".lp-alt-item").forEach(item => {
            const letra = item.dataset.letra;
            if (letra === q.correta) {
                item.classList.add("correta");
            } else if (letra === alternativaSelecionada && !acertou) {
                item.classList.add("errada");
            }
        });

        elFeedback.style.display = "block";

        if (acertou) {
            elXpBadge.textContent = `✔️ +${q.xp} XP`;
            elXpBadge.classList.add("ganhou");
            elFeedback.className = "lp-quiz-feedback acerto";
            elFeedback.innerHTML = `
                Parabéns! Você acertou e ganharia <strong>+${q.xp} XP</strong>!<br>
                <span style="font-weight: 400;">${q.comentario}</span><br>
                <a href="cadastro.php">Crie sua conta grátis para salvar seu XP →</a>
            `;
        } else {
            elFeedback.className = "lp-quiz-feedback erro";
            elFeedback.innerHTML = `
                Resposta incorreta. A alternativa certa é a <strong>${q.correta}</strong>.<br>
                <span style="font-weight: 400;">${q.comentario}</span><br>
                <a href="cadastro.php">Pratique com milhares de questões no Gabarita →</a>
            `;
        }
    });

    btnNext.addEventListener("click", () => {
        indiceAtual = (indiceAtual + 1) % questoesDemo.length;
        carregarQuestao(indiceAtual);
    });

    carregarQuestao(indiceAtual);
});

const navLinks = document.querySelectorAll(".nav-links a");
const sections = document.querySelectorAll("section");


navLinks.forEach(link => {

    link.addEventListener("click", () => {

        navLinks.forEach(item => {
            item.classList.remove("active");
        });

        link.classList.add("active");
    });

});


const observer = new IntersectionObserver((entries) => {

    entries.forEach(entry => {

        if (entry.isIntersecting) {

            navLinks.forEach(link => {
                link.classList.remove("active");
            });

            const activeLink = document.querySelector(
                `.nav-links a[href="#${entry.target.id}"]`
            );

            if (activeLink) {
                activeLink.classList.add("active");
            }
        }

    });

}, {
    threshold: 1
});

sections.forEach(section => {
    observer.observe(section);
});

const btnFiltrar = document.getElementById('btnFiltrar');
const searchInput = document.getElementById('searchInput');
const emptyState = document.getElementById('emptyState');
const questionsContainer = document.getElementById('questionsContainer');

function dispararBusca() {
    emptyState.classList.add('g-hidden');
    questionsContainer.classList.remove('g-hidden');
}

btnFiltrar.addEventListener('click', dispararBusca);
searchInput.addEventListener('keypress', function (e) {
    if (e.key === 'Enter') {
        dispararBusca();
    }
});

const items = document.querySelectorAll('.g-alternative-item');
items.forEach(item => {
    item.addEventListener('click', () => {
        items.forEach(i => i.classList.remove('g-selected'));
        item.add('g-selected');
    });
});

document.addEventListener("DOMContentLoaded", function () {
    // Detecta qual elemento possui a barra de rolagem ativa
    const container = document.querySelector(".g-content-area");
    const usaContainer = container && container.scrollHeight > container.clientHeight;

    // 1. Salva a posição exata antes do envio
    document.querySelectorAll(".form-responder").forEach(function (form) {
        form.addEventListener("submit", function () {
            const posicao = usaContainer ? container.scrollTop : window.scrollY;
            sessionStorage.setItem("scrollPos", posicao);
        });
    });

    // 2. Restaura instantaneamente após o recarregamento
    const scrollPos = sessionStorage.getItem("scrollPos");
    if (scrollPos !== null) {
        const destino = parseInt(scrollPos, 10);
        
        if (usaContainer) {
            container.style.scrollBehavior = "auto";
            container.scrollTop = destino;
        } else {
            window.scrollTo({ top: destino, behavior: "instant" });
        }
        
        sessionStorage.removeItem("scrollPos");
    }
});


document.addEventListener("DOMContentLoaded", () => {
    document.querySelectorAll(".btn-toggle-comentario").forEach(botao => {
        botao.addEventListener("click", () => {
            const targetId = botao.getAttribute("data-target");
            const caixa = document.getElementById(targetId);
            if (!caixa) return;

            const estaOculto = caixa.style.display === "none" || caixa.style.display === "";
            caixa.style.display = estaOculto ? "block" : "none";
            botao.textContent = estaOculto ? "Ocultar Comentário" : "Ver Comentário do Professor";
        });
    });
});
