// Gráficos do Painel de dados (resources/views/livewire/painel-dados.blade.php), com Chart.js.
// Cada gráfico é um x-data="grafico({...})" com os dados vindos do Blade. As cores não ficam aqui: saem das
// amostras escondidas #cores-graficos (classes do Tailwind), então seguem a paleta e o tema claro/escuro.
// Redesenho: quando os números mudam (filtro de semestre), o wire:key do gráfico muda e o Livewire troca o
// elemento (o destroy() abaixo apaga a instância antiga); quando o tema muda (classe .dark no <html>),
// o próprio gráfico se redesenha com as cores novas.
import {
    ArcElement, BarController, BarElement, CategoryScale, Chart, DoughnutController, Legend, LinearScale, Tooltip,
} from 'chart.js';

Chart.register(ArcElement, BarController, BarElement, CategoryScale, DoughnutController, Legend, LinearScale, Tooltip);

// Número na ponta de cada barra, por fora (acima nas colunas, à direita nas barras deitadas): com 30 num item e
// 1 no outro, a barra do 1 fica minúscula e o número diz quanto vale. Zero fica encostado no eixo. Plugin local
// (só nos gráficos que o pedem em options.plugins.valoresNasBarras), para não instalar o chartjs-plugin-datalabels.
const valoresNasBarras = {
    id: 'valoresNasBarras',
    afterDatasetsDraw(grafico, _argumentos, opcoes) {
        if (!opcoes?.cor) return;
        const { ctx } = grafico;
        const horizontal = grafico.options.indexAxis === 'y';
        ctx.save();
        ctx.font = `700 12px ${Chart.defaults.font.family}`;
        ctx.fillStyle = opcoes.cor;
        ctx.textAlign = horizontal ? 'left' : 'center';
        ctx.textBaseline = horizontal ? 'middle' : 'bottom';
        grafico.data.datasets.forEach((conjunto, indice) => {
            if (!grafico.isDatasetVisible(indice)) return;
            grafico.getDatasetMeta(indice).data.forEach((barra, posicao) => {
                const valor = conjunto.data[posicao];
                if (valor === null || valor === undefined) return;
                const texto = opcoes.percentual ? `${valor}%` : String(valor);
                if (horizontal) ctx.fillText(texto, barra.x + 5, barra.y);
                else ctx.fillText(texto, barra.x, barra.y - 4);
            });
        });
        ctx.restore();
    },
};

function cores() {
    const amostras = document.getElementById('cores-graficos');
    const ler = (nome, propriedade = 'color') => {
        const amostra = amostras?.querySelector(`[data-cor="${nome}"]`);
        return amostra ? getComputedStyle(amostra)[propriedade] : '#64748b';
    };

    return {
        primaria: ler('primaria', 'backgroundColor'), verde: ler('verde', 'backgroundColor'),
        amarelo: ler('amarelo', 'backgroundColor'), cinza: ler('cinza', 'backgroundColor'),
        cartao: ler('cartao', 'backgroundColor'), texto: ler('texto'), valor: ler('valor'), borda: ler('borda', 'borderTopColor'),
    };
}

// Rótulo comprido (área solicitante) cortado no eixo; o tooltip mostra o nome inteiro.
const encurtar = (texto, limite) => (texto.length > limite ? `${texto.slice(0, limite - 1)}…` : texto);
// Colunas: rótulo de várias palavras quebra em linhas ("Não / informada"), para não girar o texto.
const quebrar = (texto) => (texto.includes(' ') ? texto.split(' ') : texto);

function configuracao({ tipo, rotulos, series, horizontal = false, percentual = false }, paleta) {
    const corDe = (nome) => paleta[nome] ?? paleta.primaria;
    const base = {
        responsive: true,
        maintainAspectRatio: false,
        animation: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? false : undefined,
        plugins: {
            legend: { display: series.length > 1, position: 'bottom', labels: { boxWidth: 12, boxHeight: 12, padding: 14 } },
            tooltip: {
                callbacks: {
                    title: (itens) => rotulos[itens[0].dataIndex],
                    ...(percentual ? { label: (item) => `${horizontal ? item.parsed.x : item.parsed.y}%` } : {}),
                },
            },
        },
    };

    if (tipo === 'rosca') {
        return {
            type: 'doughnut',
            data: {
                labels: rotulos,
                datasets: [{ data: series[0].valores, backgroundColor: series[0].cores.map(corDe), borderColor: paleta.cartao, borderWidth: 2 }],
            },
            options: { ...base, cutout: '62%', plugins: { ...base.plugins, legend: { display: false } } },
        };
    }

    const eixoValor = {
        beginAtZero: true,
        border: { display: false },
        grid: { color: paleta.borda },
        ticks: percentual ? { callback: (valor) => `${valor}%` } : { precision: 0 },
        // Folga acima do maior valor para o número da ponta não encostar na borda (o % para em 100).
        ...(percentual ? { min: 0, max: 100 } : { grace: '12%' }),
    };
    const eixoCategoria = {
        grid: { display: false },
        border: { color: paleta.borda },
        ticks: { autoSkip: false, callback: (_, indice) => (horizontal ? encurtar(rotulos[indice], 18) : quebrar(rotulos[indice])) },
    };

    return {
        type: 'bar',
        data: {
            labels: rotulos,
            datasets: series.map((serie) => ({
                label: serie.rotulo,
                data: serie.valores,
                backgroundColor: serie.cores ? serie.cores.map(corDe) : corDe(serie.cor),
                borderRadius: 4,
                borderSkipped: 'start',
                maxBarThickness: 28,
            })),
        },
        plugins: [valoresNasBarras],
        options: {
            ...base,
            plugins: {
                ...base.plugins,
                // Sem função aqui: o Chart.js chamaria a função das opções como opção "scriptable".
                valoresNasBarras: { cor: paleta.valor, percentual },
            },
            // Espaço fora da área das barras para o número da maior (ex.: "100%" no topo do eixo).
            layout: { padding: horizontal ? { right: 28 } : { top: 20 } },
            indexAxis: horizontal ? 'y' : 'x',
            scales: horizontal ? { x: eixoValor, y: eixoCategoria } : { x: eixoCategoria, y: eixoValor },
        },
    };
}

function grafico(dados) {
    let instancia = null;
    let observador = null;

    return {
        init() {
            this.desenhar();
            let escuro = document.documentElement.classList.contains('dark');
            observador = new MutationObserver(() => {
                const agora = document.documentElement.classList.contains('dark');
                if (agora !== escuro) {
                    escuro = agora;
                    this.desenhar();
                }
            });
            observador.observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });
        },
        desenhar() {
            instancia?.destroy();
            const paleta = cores();
            Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;
            Chart.defaults.color = paleta.texto;
            Chart.defaults.borderColor = paleta.borda;
            instancia = new Chart(this.$refs.tela, configuracao(dados, paleta));
        },
        destroy() {
            observador?.disconnect();
            instancia?.destroy();
            instancia = null;
        },
    };
}

const registrar = () => window.Alpine.data('grafico', grafico);
if (window.Alpine) registrar();
else document.addEventListener('alpine:init', registrar);
