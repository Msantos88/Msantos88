package br.com.barbearia.application;

import br.com.barbearia.domain.Agendamento;
import br.com.barbearia.domain.Avaliacao;
import br.com.barbearia.domain.StatusAgendamento;
import org.springframework.dao.DataIntegrityViolationException;
import org.springframework.data.domain.PageRequest;
import org.springframework.stereotype.Service;
import org.springframework.transaction.annotation.Transactional;

import java.math.BigDecimal;
import java.math.RoundingMode;
import java.time.Clock;
import java.time.LocalDateTime;
import java.util.List;
import java.util.Optional;
import java.util.UUID;

/**
 * Avaliações próprias: só quem teve o atendimento concluído avalia, uma vez por agendamento,
 * até {@code diasParaAvaliar} dias depois do atendimento.
 */
@Service
public class AvaliacaoService {

    private static final int ULTIMAS_PUBLICAS = 20;
    private static final int ULTIMAS_ADMIN = 100;

    private final AvaliacaoRepository avaliacoes;
    private final AgendamentoRepository agendamentos;
    private final PerfilProperties perfil;
    private final Clock clock;

    public AvaliacaoService(AvaliacaoRepository avaliacoes, AgendamentoRepository agendamentos,
                            PerfilProperties perfil, Clock clock) {
        this.avaliacoes = avaliacoes;
        this.agendamentos = agendamentos;
        this.perfil = perfil;
        this.clock = clock;
    }

    public record Situacao(boolean podeAvaliar, LocalDateTime avaliarAte, Optional<Avaliacao> avaliacao) {
    }

    public record Resumo(BigDecimal media, long total, long[] porNota, List<Avaliacao> ultimas) {
    }

    @Transactional(readOnly = true)
    public Situacao situacao(UUID agendamentoId) {
        Agendamento a = agendamento(agendamentoId);
        Optional<Avaliacao> existente = avaliacoes.findByAgendamentoId(agendamentoId);
        LocalDateTime ate = prazo(a);
        boolean pode = existente.isEmpty() && ate != null && agora().isBefore(ate);
        return new Situacao(pode, ate, existente);
    }

    @Transactional
    public Avaliacao avaliar(UUID agendamentoId, int nota, String comentario) {
        Agendamento a = agendamento(agendamentoId);
        if (a.getStatus() != StatusAgendamento.CONCLUIDO || a.getConcluidoEm() == null) {
            throw new RegraDeNegocioException("A avaliação fica disponível depois do atendimento.");
        }
        if (!agora().isBefore(prazo(a))) {
            throw new RegraDeNegocioException("O prazo para avaliar este atendimento terminou.");
        }
        if (avaliacoes.findByAgendamentoId(agendamentoId).isPresent()) {
            throw new RegraDeNegocioException("Este atendimento já foi avaliado. Obrigado!");
        }
        if (nota < 1 || nota > 5) {
            throw new RegraDeNegocioException("Escolha uma nota de 1 a 5 estrelas.");
        }
        try {
            return avaliacoes.saveAndFlush(new Avaliacao(a, nota, comentario, agora()));
        } catch (DataIntegrityViolationException e) {
            // duas requisições simultâneas: o índice único garante uma só avaliação
            throw new RegraDeNegocioException("Este atendimento já foi avaliado. Obrigado!");
        }
    }

    @Transactional(readOnly = true)
    public Resumo resumo() {
        long[] porNota = new long[5];
        long total = 0;
        long soma = 0;
        for (Object[] linha : avaliacoes.contarPorNota()) {
            int nota = ((Number) linha[0]).intValue();
            long qtd = ((Number) linha[1]).longValue();
            porNota[nota - 1] = qtd;
            total += qtd;
            soma += nota * qtd;
        }
        BigDecimal media = total == 0 ? null
                : BigDecimal.valueOf(soma).divide(BigDecimal.valueOf(total), 1, RoundingMode.HALF_UP);
        return new Resumo(media, total, porNota,
                avaliacoes.findByOcultaFalseOrderByCriadaEmDesc(PageRequest.of(0, ULTIMAS_PUBLICAS)));
    }

    // ------------------------------------------------------------------ painel da barbearia

    @Transactional(readOnly = true)
    public List<Avaliacao> listarTodas() {
        return avaliacoes.findAllByOrderByCriadaEmDesc(PageRequest.of(0, ULTIMAS_ADMIN));
    }

    @Transactional
    public Avaliacao responder(Long id, String texto) {
        Avaliacao av = buscar(id);
        av.responder(texto, agora());
        return av;
    }

    @Transactional
    public Avaliacao definirOculta(Long id, boolean oculta) {
        Avaliacao av = buscar(id);
        av.definirOculta(oculta);
        return av;
    }

    private Avaliacao buscar(Long id) {
        return avaliacoes.findById(id).orElseThrow(() -> new NaoEncontradoException("Avaliação não encontrada"));
    }

    private Agendamento agendamento(UUID id) {
        return agendamentos.findById(id).orElseThrow(() -> new NaoEncontradoException("Agendamento não encontrado"));
    }

    private LocalDateTime prazo(Agendamento a) {
        return a.getConcluidoEm() == null ? null : a.getConcluidoEm().plusDays(perfil.diasParaAvaliar());
    }

    private LocalDateTime agora() {
        return LocalDateTime.now(clock);
    }
}
