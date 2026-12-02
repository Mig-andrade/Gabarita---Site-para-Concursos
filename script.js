document.addEventListener("DOMContentLoaded", () => {
    // 1. CARD INTERATIVO DA TELA INICIAL (LANDING PAGE)
    const quizCard = document.getElementById("lpQuizCard");
    if (quizCard) {
        const questoesDemo = [
            {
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

            elXpBadge.innerHTML = `<span class="material-symbols-rounded g-icon-blue-sm">bolt</span> +${q.xp} XP`;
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
                elXpBadge.innerHTML = `<span class="material-symbols-rounded g-icon-blue-sm">check_circle</span> +${q.xp} XP`;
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
    }

    // 2. ABRIR/FECHAR COMENTÁRIO DO PROFESSOR (PÁGINA DE QUESTÕES)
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

    // 3. DESTAQUE VISUAL NA ALTERNATIVA SELECIONADA (PÁGINA DE QUESTÕES)
    document.querySelectorAll('.g-alternative-item input[type="radio"]').forEach(radio => {
        radio.addEventListener("change", () => {
            const lista = radio.closest(".g-alternatives-list");
            if (!lista) return;
            lista.querySelectorAll(".g-alternative-item").forEach(item => item.classList.remove("g-selected"));
            const parentItem = radio.closest(".g-alternative-item");
            if (parentItem) parentItem.classList.add("g-selected");
        });
    });

    // 4. MOSTRAR/OCULTAR SENHA (LOGIN E CADASTRO)
    document.querySelectorAll(".toggle-password").forEach(btn => {
        btn.addEventListener("click", () => {
            const wrapper = btn.closest(".input-password-wrapper");
            const input = wrapper ? wrapper.querySelector("input") : null;
            if (!input) return;
            input.type = input.type === "password" ? "text" : "password";
        });
    });
});
