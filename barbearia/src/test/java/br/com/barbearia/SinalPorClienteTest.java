package br.com.barbearia;

import br.com.barbearia.application.AgendamentoRepository;
import br.com.barbearia.application.ClienteMarcadoRepository;
import br.com.barbearia.domain.StatusAgendamento;
import com.fasterxml.jackson.databind.JsonNode;
import com.fasterxml.jackson.databind.ObjectMapper;
import org.junit.jupiter.api.AfterEach;
import org.junit.jupiter.api.BeforeEach;
import org.junit.jupiter.api.Test;
import org.springframework.beans.factory.annotation.Autowired;
import org.springframework.boot.test.autoconfigure.web.servlet.AutoConfigureMockMvc;
import org.springframework.boot.test.context.SpringBootTest;
import org.springframework.boot.test.context.TestConfiguration;
import org.springframework.context.annotation.Bean;
import org.springframework.context.annotation.Primary;
import org.springframework.http.MediaType;
import org.springframework.test.context.ActiveProfiles;
import org.springframework.test.web.servlet.MockMvc;
import org.springframework.test.web.servlet.ResultActions;

import java.time.LocalDateTime;
import java.time.ZoneId;
import java.util.UUID;

import static org.assertj.core.api.Assertions.assertThat;
import static org.springframework.security.test.web.servlet.request.SecurityMockMvcRequestPostProcessors.csrf;
import static org.springframework.security.test.web.servlet.request.SecurityMockMvcRequestPostProcessors.httpBasic;
import static org.springframework.test.web.servlet.request.MockMvcRequestBuilders.get;
import static org.springframework.test.web.servlet.request.MockMvcRequestBuilders.post;
import static org.springframework.test.web.servlet.result.MockMvcResultMatchers.jsonPath;
import static org.springframework.test.web.servlet.result.MockMvcResultMatchers.status;

/** Sinal padrão 0%: só clientes marcados (ex.: faltaram) pagam sinal. */
@SpringBootTest(properties = "barbearia.percentual-sinal=0")
@AutoConfigureMockMvc
@ActiveProfiles("test")
class SinalPorClienteTest {

    static final LocalDateTime AGORA = LocalDateTime.of(2026, 11, 17, 8, 0);

    @TestConfiguration
    static class Config {
        @Bean
        @Primary
        RelogioDeTeste relogioDeTeste() {
            return new RelogioDeTeste(AGORA, ZoneId.of("America/Sao_Paulo"));
        }
    }

    @Autowired MockMvc mvc;
    @Autowired ObjectMapper json;
    @Autowired RelogioDeTeste relogio;
    @Autowired AgendamentoRepository agendamentos;
    @Autowired ClienteMarcadoRepository marcados;

    @BeforeEach
    @AfterEach
    void limpar() {
        agendamentos.deleteAll();
        marcados.deleteAll();
        relogio.definir(AGORA);
    }

    @Test
    void clienteNaoMarcadoAgendaSemPixEHorarioJaFicaGarantido() throws Exception {
        JsonNode ag = reservar("10:00", "Ana Souza", "(11) 91111-2222", "ana@exemplo.com");

        assertThat(ag.get("status").asText()).isEqualTo("CONFIRMADO");
        assertThat(ag.get("valorSinal").decimalValue()).isEqualByComparingTo("0");
        assertThat(ag.get("valorRestante").decimalValue()).isEqualByComparingTo("50.00");
        assertThat(ag.get("pix").isNull()).isTrue();
        assertThat(agendamentos.findById(UUID.fromString(ag.get("id").asText())).orElseThrow().getPagamentoId()).isNull();
    }

    @Test
    void quemFaltouPassaAPagarOSinalDefinidoPelaBarbearia() throws Exception {
        String id = reservar("10:00", "Bruno Lima", "11933334444", "bruno@exemplo.com").get("id").asText();

        // falta sem percentual: só registra
        admin(post("/api/admin/agendamentos/" + id + "/falta").contentType(MediaType.APPLICATION_JSON).content("{}"))
                .andExpect(status().isOk())
                .andExpect(jsonPath("$.status").value("NAO_COMPARECEU"))
                .andExpect(jsonPath("$.percentualExigidoDoCliente").value(0));
        admin(post("/api/admin/agendamentos/" + id + "/falta").contentType(MediaType.APPLICATION_JSON).content("{}"))
                .andExpect(status().isUnprocessableEntity()); // só de confirmados

        String outro = reservar("11:00", "Bruno Lima", "11933334444", "bruno@exemplo.com").get("id").asText();
        admin(post("/api/admin/agendamentos/" + outro + "/falta").contentType(MediaType.APPLICATION_JSON)
                .content("{\"percentualSinal\":100}"))
                .andExpect(jsonPath("$.percentualExigidoDoCliente").value(100));

        // mesmo telefone (com 55 e formatação diferente) ou mesmo e-mail com outro telefone: paga 100%
        JsonNode porTelefone = reservar("12:00", "Bruno", "+55 11 93333-4444", "outro@exemplo.com");
        assertThat(porTelefone.get("status").asText()).isEqualTo("AGUARDANDO_PAGAMENTO");
        assertThat(porTelefone.get("valorSinal").decimalValue()).isEqualByComparingTo("50.00");
        assertThat(porTelefone.get("percentualSinal").asInt()).isEqualTo(100);
        assertThat(porTelefone.at("/pix/copiaECola").asText()).isNotBlank();

        agendamentos.deleteById(UUID.fromString(porTelefone.get("id").asText()));
        JsonNode porEmail = reservar("13:00", "Bruno", "11900001111", "BRUNO@exemplo.com");
        assertThat(porEmail.get("valorSinal").decimalValue()).isEqualByComparingTo("50.00");
    }

    @Test
    void barbeariaMarcaEDesmarcaClienteManualmente() throws Exception {
        admin(post("/api/admin/clientes-marcados").contentType(MediaType.APPLICATION_JSON)
                .content("{\"nome\":\"Caio\",\"telefone\":\"(11) 95555-6666\",\"percentualSinal\":50,\"motivo\":\"faltou 2x\"}"))
                .andExpect(status().isOk());
        // marcar de novo atualiza o percentual em vez de duplicar
        String r = admin(post("/api/admin/clientes-marcados").contentType(MediaType.APPLICATION_JSON)
                .content("{\"nome\":\"Caio\",\"telefone\":\"11955556666\",\"percentualSinal\":30}"))
                .andExpect(status().isOk()).andReturn().getResponse().getContentAsString();
        long idMarcado = json.readTree(r).get("id").asLong();
        assertThat(marcados.count()).isEqualTo(1);

        JsonNode ag = reservar("10:00", "Caio Dias", "11955556666", "caio@exemplo.com");
        assertThat(ag.get("valorSinal").decimalValue()).isEqualByComparingTo("15.00"); // 30% de 50
        agendamentos.deleteAll();

        mvc.perform(post("/api/admin/clientes-marcados/" + idMarcado + "/remover").with(csrf()))
                .andExpect(status().isUnauthorized());
        admin(post("/api/admin/clientes-marcados/" + idMarcado + "/remover")).andExpect(status().isNoContent());
        assertThat(reservar("10:00", "Caio Dias", "11955556666", "caio@exemplo.com").get("status").asText())
                .isEqualTo(StatusAgendamento.CONFIRMADO.name());

        admin(get("/api/admin/clientes-marcados")).andExpect(jsonPath("$.length()").value(0));
    }

    private ResultActions admin(org.springframework.test.web.servlet.request.MockHttpServletRequestBuilder req) throws Exception {
        return mvc.perform(req.with(csrf()).with(httpBasic("admin", "senha-de-teste-123")));
    }

    private JsonNode reservar(String hora, String nome, String telefone, String email) throws Exception {
        String corpo = """
                {"servicoId":1,"barbeiroId":1,"inicio":"2026-11-17T%s:00","clienteNome":"%s","clienteTelefone":"%s","clienteEmail":"%s"}
                """.formatted(hora, nome, telefone, email);
        return json.readTree(mvc.perform(post("/api/agendamentos").contentType(MediaType.APPLICATION_JSON).content(corpo))
                .andExpect(status().isCreated()).andReturn().getResponse().getContentAsString());
    }
}
