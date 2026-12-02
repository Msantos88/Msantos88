package br.com.barbearia.adapters.web;

import br.com.barbearia.application.AvaliacaoService;
import br.com.barbearia.application.PerfilProperties;
import br.com.barbearia.application.ReputacaoGoogle;
import br.com.barbearia.domain.Agendamento;
import br.com.barbearia.domain.Avaliacao;
import br.com.barbearia.domain.Barbeiro;
import br.com.barbearia.domain.ClienteMarcado;
import br.com.barbearia.domain.Servico;
import br.com.barbearia.domain.StatusAgendamento;
import jakarta.validation.constraints.Email;
import jakarta.validation.constraints.Max;
import jakarta.validation.constraints.Min;
import jakarta.validation.constraints.NotBlank;
import jakarta.validation.constraints.NotNull;
import jakarta.validation.constraints.Pattern;
import jakarta.validation.constraints.Size;

import java.math.BigDecimal;
import java.time.LocalDate;
import java.time.LocalDateTime;
import java.util.List;
import java.util.UUID;

final class Dtos {

    private Dtos() {
    }

    record ServicoDto(Long id, String nome, String descricao, BigDecimal preco, BigDecimal sinal, int duracaoMinutos) {
    }

    record BarbeiroDto(Long id, String nome) {
        static BarbeiroDto de(Barbeiro b) {
            return new BarbeiroDto(b.getId(), b.getNome());
        }
    }

    record NovoAgendamentoRequest(
            @NotNull Long servicoId,
            @NotNull Long barbeiroId,
            @NotNull LocalDateTime inicio,
            @NotBlank @Size(max = 100) String clienteNome,
            @NotBlank @Pattern(regexp = "^[0-9()+\\-\\s]{10,20}$", message = "telefone inválido") String clienteTelefone,
            @NotBlank @Email @Size(max = 150) String clienteEmail) {
    }

    record PixDto(String copiaECola, String qrCodeBase64, String url) {
    }

    /** Visão do cliente: sem dados de outros clientes. */
    record AgendamentoDto(UUID id, StatusAgendamento status, String servico, String barbeiro,
                          LocalDateTime inicio, LocalDateTime fim, String clienteNome,
                          BigDecimal valorTotal, BigDecimal valorSinal, BigDecimal valorRestante,
                          int percentualSinal, java.time.OffsetDateTime pagarAte, PixDto pix) {
        static AgendamentoDto de(Agendamento a, java.time.ZoneId fuso) {
            PixDto pix = a.getStatus() == StatusAgendamento.AGUARDANDO_PAGAMENTO
                    ? new PixDto(a.getPixCopiaECola(), a.getPixQrCodeBase64(), a.getPixUrl())
                    : null;
            return new AgendamentoDto(a.getId(), a.getStatus(), a.getServico().getNome(), a.getBarbeiro().getNome(),
                    a.getInicio(), a.getFim(), a.getClienteNome(), a.getValorTotal(), a.getValorSinal(),
                    a.getValorRestante(), a.getPercentualSinal(), a.getExpiraEm().atZone(fuso).toOffsetDateTime(), pix);
        }
    }

    record AgendamentoAdminDto(UUID id, StatusAgendamento status, String servico, String barbeiro,
                               LocalDateTime inicio, LocalDateTime fim, String clienteNome,
                               String clienteTelefone, String clienteEmail, BigDecimal valorTotal,
                               BigDecimal valorSinal, BigDecimal valorRestante, String pagamentoId,
                               LocalDateTime pagoEm, int percentualExigidoDoCliente) {
        static AgendamentoAdminDto de(Agendamento a, int percentualExigidoDoCliente) {
            return new AgendamentoAdminDto(a.getId(), a.getStatus(), a.getServico().getNome(),
                    a.getBarbeiro().getNome(), a.getInicio(), a.getFim(), a.getClienteNome(),
                    a.getClienteTelefone(), a.getClienteEmail(), a.getValorTotal(), a.getValorSinal(),
                    a.getValorRestante(), a.getPagamentoId(), a.getPagoEm(), percentualExigidoDoCliente);
        }
    }

    record InfoDto(String nome, int percentualSinal, int minutosParaPagarSinal, int diasMaximosParaAgendar,
                   java.util.Set<java.time.DayOfWeek> diasDeFuncionamento, boolean pagamentoSimulado,
                   PerfilDto perfil) {
    }

    record PerfilDto(String endereco, String whatsapp, String instagram, String linkGoogleMaps,
                     String linkAvaliarNoGoogle) {
        static PerfilDto de(PerfilProperties p) {
            return new PerfilDto(vazioParaNulo(p.endereco()), vazioParaNulo(p.whatsapp()),
                    vazioParaNulo(p.instagram()), p.linkGoogleMaps(), p.linkAvaliarNoGoogle());
        }
    }

    // ---------------------------------------------------------------- avaliações

    record NovaAvaliacaoRequest(
            @Min(value = 1, message = "escolha de 1 a 5 estrelas") @Max(value = 5, message = "escolha de 1 a 5 estrelas") int nota,
            @Size(max = Avaliacao.TAMANHO_MAXIMO_TEXTO) String comentario) {
    }

    record AvaliacaoPublicaDto(int nota, String comentario, String cliente, String barbeiro, LocalDate data,
                               String resposta) {
        static AvaliacaoPublicaDto de(Avaliacao a) {
            return new AvaliacaoPublicaDto(a.getNota(), a.getComentario(), a.getClienteNome(),
                    a.getBarbeiro().getNome(), a.getCriadaEm().toLocalDate(), a.getResposta());
        }
    }

    record SituacaoAvaliacaoDto(boolean podeAvaliar, LocalDateTime avaliarAte, AvaliacaoPublicaDto avaliacao) {
        static SituacaoAvaliacaoDto de(AvaliacaoService.Situacao s) {
            return new SituacaoAvaliacaoDto(s.podeAvaliar(), s.avaliarAte(),
                    s.avaliacao().map(AvaliacaoPublicaDto::de).orElse(null));
        }
    }

    record AvaliacoesPropriasDto(BigDecimal media, long total, long[] porNota, List<AvaliacaoPublicaDto> avaliacoes) {
    }

    /** Nota própria e nota do Google sempre separadas: os termos do Google não permitem misturá-las. */
    record ReputacaoDto(AvaliacoesPropriasDto clientes, ReputacaoGoogle.NotaGoogle google,
                        String linkAvaliarNoGoogle, String linkGoogleMaps) {
    }

    record AvaliacaoAdminDto(Long id, int nota, String comentario, String cliente, String clienteTelefone,
                             String barbeiro, String servico, LocalDateTime atendimento, LocalDateTime criadaEm,
                             boolean oculta, String resposta) {
        static AvaliacaoAdminDto de(Avaliacao a) {
            Agendamento ag = a.getAgendamento();
            return new AvaliacaoAdminDto(a.getId(), a.getNota(), a.getComentario(), ag.getClienteNome(),
                    ag.getClienteTelefone(), a.getBarbeiro().getNome(), ag.getServico().getNome(), ag.getInicio(),
                    a.getCriadaEm(), a.isOculta(), a.getResposta());
        }
    }

    record RespostaRequest(@Size(max = Avaliacao.TAMANHO_MAXIMO_TEXTO) String texto) {
    }

    record OcultarRequest(boolean oculta) {
    }

    // ---------------------------------------------------------------- clientes com sinal obrigatório

    /** Falta registrada; com {@code percentualSinal} preenchido, o cliente passa a pagar esse sinal. */
    record FaltaRequest(@Min(1) @Max(100) Integer percentualSinal, @Size(max = 255) String motivo) {
    }

    record MarcarClienteRequest(@NotBlank @Size(max = 100) String nome,
                                @NotBlank @Pattern(regexp = "^[0-9()+\\-\\s]{10,20}$", message = "telefone inválido") String telefone,
                                @Email @Size(max = 150) String email,
                                @Min(1) @Max(100) int percentualSinal,
                                @Size(max = 255) String motivo) {
    }

    record ClienteMarcadoDto(Long id, String nome, String telefone, String email, int percentualSinal,
                             String motivo, LocalDateTime criadoEm) {
        static ClienteMarcadoDto de(ClienteMarcado c) {
            return new ClienteMarcadoDto(c.getId(), c.getNome(), c.getTelefone(), c.getEmail(),
                    c.getPercentualSinal(), c.getMotivo(), c.getCriadoEm());
        }
    }

    private static String vazioParaNulo(String s) {
        return s == null || s.isBlank() ? null : s.strip();
    }

    record ErroDto(String mensagem) {
    }

    static ServicoDto servico(Servico s, BigDecimal sinal) {
        return new ServicoDto(s.getId(), s.getNome(), s.getDescricao(), s.getPreco(), sinal, s.getDuracaoMinutos());
    }
}
