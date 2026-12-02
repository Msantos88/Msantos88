package br.com.barbearia.domain;

import jakarta.persistence.Entity;
import jakarta.persistence.GeneratedValue;
import jakarta.persistence.GenerationType;
import jakarta.persistence.Id;
import jakarta.persistence.Table;

import java.time.LocalDateTime;

/**
 * Cliente que a barbearia marcou (ex.: não compareceu): nas próximas reservas precisa pagar
 * {@code percentualSinal}% via PIX para garantir o horário. Identificado pelo telefone e pelo e-mail.
 */
@Entity
@Table(name = "cliente_marcado")
public class ClienteMarcado {

    @Id
    @GeneratedValue(strategy = GenerationType.IDENTITY)
    private Long id;
    private String telefone;
    private String email;
    private String nome;
    private int percentualSinal;
    private String motivo;
    private LocalDateTime criadoEm;

    protected ClienteMarcado() {
    }

    public ClienteMarcado(String telefone, String email, String nome, int percentualSinal, String motivo,
                          LocalDateTime agora) {
        this.telefone = telefone;
        this.criadoEm = agora;
        atualizar(email, nome, percentualSinal, motivo);
    }

    public void atualizar(String email, String nome, int percentualSinal, String motivo) {
        if (percentualSinal < 1 || percentualSinal > 100) {
            throw new IllegalArgumentException("O percentual do sinal deve ser de 1 a 100");
        }
        if (email != null && !email.isBlank()) {
            this.email = email;
        }
        this.nome = nome;
        this.percentualSinal = percentualSinal;
        this.motivo = motivo == null || motivo.isBlank() ? null : motivo.strip();
    }

    public Long getId() { return id; }
    public String getTelefone() { return telefone; }
    public String getEmail() { return email; }
    public String getNome() { return nome; }
    public int getPercentualSinal() { return percentualSinal; }
    public String getMotivo() { return motivo; }
    public LocalDateTime getCriadoEm() { return criadoEm; }
}
