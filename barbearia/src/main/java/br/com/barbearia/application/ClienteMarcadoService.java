package br.com.barbearia.application;

import br.com.barbearia.domain.ClienteMarcado;
import org.springframework.stereotype.Service;
import org.springframework.transaction.annotation.Transactional;

import java.time.Clock;
import java.time.LocalDateTime;
import java.util.List;
import java.util.Locale;

/** Clientes que precisam pagar sinal para reservar (ex.: faltaram sem avisar). */
@Service
public class ClienteMarcadoService {

    private final ClienteMarcadoRepository repositorio;
    private final Clock clock;

    public ClienteMarcadoService(ClienteMarcadoRepository repositorio, Clock clock) {
        this.repositorio = repositorio;
        this.clock = clock;
    }

    public static String normalizarTelefone(String telefone) {
        String t = telefone == null ? "" : telefone.replaceAll("\\D", "");
        // aceita com ou sem o 55 do Brasil
        return t.length() > 11 && t.startsWith("55") ? t.substring(2) : t;
    }

    public static String normalizarEmail(String email) {
        return email == null || email.isBlank() ? null : email.trim().toLowerCase(Locale.ROOT);
    }

    /** Maior percentual exigido para este cliente, ou 0 se ele não está marcado. */
    @Transactional(readOnly = true)
    public int percentualExigido(String telefone, String email) {
        String e = normalizarEmail(email);
        return repositorio.buscarPorTelefoneOuEmail(normalizarTelefone(telefone), e == null ? "" : e).stream()
                .mapToInt(ClienteMarcado::getPercentualSinal).max().orElse(0);
    }

    @Transactional
    public ClienteMarcado marcar(String telefone, String email, String nome, int percentual, String motivo) {
        String t = normalizarTelefone(telefone);
        if (t.length() < 10 || t.length() > 11) {
            throw new RegraDeNegocioException("Telefone inválido. Informe o DDD e o número.");
        }
        if (nome == null || nome.isBlank()) {
            throw new RegraDeNegocioException("Informe o nome do cliente.");
        }
        if (percentual < 1 || percentual > 100) {
            throw new RegraDeNegocioException("O sinal deve ser de 1% a 100%.");
        }
        String e = normalizarEmail(email);
        return repositorio.findByTelefone(t)
                .map(c -> {
                    c.atualizar(e, nome.strip(), percentual, motivo);
                    return c;
                })
                .orElseGet(() -> repositorio.save(new ClienteMarcado(t, e, nome.strip(), percentual, motivo,
                        LocalDateTime.now(clock))));
    }

    @Transactional
    public void desmarcar(Long id) {
        if (!repositorio.existsById(id)) {
            throw new NaoEncontradoException("Cliente não encontrado");
        }
        repositorio.deleteById(id);
    }

    @Transactional(readOnly = true)
    public List<ClienteMarcado> listar() {
        return repositorio.findAllByOrderByCriadoEmDesc();
    }
}
