package br.com.barbearia.domain;

import jakarta.persistence.Entity;
import jakarta.persistence.GeneratedValue;
import jakarta.persistence.GenerationType;
import jakarta.persistence.Id;
import jakarta.persistence.ManyToOne;
import jakarta.persistence.OneToOne;
import jakarta.persistence.Table;

import java.time.LocalDateTime;

/** Avaliação de um atendimento concluído, feita pelo próprio cliente. */
@Entity
@Table(name = "avaliacao")
public class Avaliacao {

    public static final int TAMANHO_MAXIMO_TEXTO = 1000;

    @Id
    @GeneratedValue(strategy = GenerationType.IDENTITY)
    private Long id;

    @OneToOne(optional = false)
    private Agendamento agendamento;

    @ManyToOne(optional = false)
    private Barbeiro barbeiro;

    private int nota;
    private String comentario;
    /** Nome exibido publicamente: primeiro nome + inicial do sobrenome. */
    private String clienteNome;
    private LocalDateTime criadaEm;
    private boolean oculta;
    private String resposta;
    private LocalDateTime respondidaEm;

    protected Avaliacao() {
    }

    public Avaliacao(Agendamento agendamento, int nota, String comentario, LocalDateTime agora) {
        if (nota < 1 || nota > 5) {
            throw new IllegalArgumentException("A nota deve ser de 1 a 5");
        }
        this.agendamento = agendamento;
        this.barbeiro = agendamento.getBarbeiro();
        this.nota = nota;
        this.comentario = textoOuNulo(comentario);
        this.clienteNome = nomePublico(agendamento.getClienteNome());
        this.criadaEm = agora;
    }

    public void responder(String texto, LocalDateTime agora) {
        this.resposta = textoOuNulo(texto);
        this.respondidaEm = resposta == null ? null : agora;
    }

    public void definirOculta(boolean oculta) {
        this.oculta = oculta;
    }

    /** "carlos eduardo silva" -> "Carlos S." (não expõe o nome completo do cliente). */
    static String nomePublico(String nomeCompleto) {
        String[] partes = nomeCompleto.trim().split("\\s+");
        String primeiro = capitalizar(partes[0]);
        if (partes.length == 1) {
            return primeiro;
        }
        String ultimo = partes[partes.length - 1];
        return primeiro + " " + Character.toUpperCase(ultimo.charAt(0)) + ".";
    }

    private static String capitalizar(String s) {
        return s.isEmpty() ? s : Character.toUpperCase(s.charAt(0)) + s.substring(1).toLowerCase(java.util.Locale.ROOT);
    }

    private static String textoOuNulo(String texto) {
        if (texto == null || texto.isBlank()) {
            return null;
        }
        String t = texto.strip();
        return t.length() > TAMANHO_MAXIMO_TEXTO ? t.substring(0, TAMANHO_MAXIMO_TEXTO) : t;
    }

    public Long getId() { return id; }
    public Agendamento getAgendamento() { return agendamento; }
    public Barbeiro getBarbeiro() { return barbeiro; }
    public int getNota() { return nota; }
    public String getComentario() { return comentario; }
    public String getClienteNome() { return clienteNome; }
    public LocalDateTime getCriadaEm() { return criadaEm; }
    public boolean isOculta() { return oculta; }
    public String getResposta() { return resposta; }
    public LocalDateTime getRespondidaEm() { return respondidaEm; }
}
