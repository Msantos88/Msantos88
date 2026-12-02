package br.com.barbearia;

import br.com.barbearia.adapters.payment.SimuladorGateway;
import br.com.barbearia.application.AgendamentoRepository;
import br.com.barbearia.application.AgendamentoService;
import br.com.barbearia.application.AvaliacaoRepository;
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

import java.time.Duration;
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

@SpringBootTest(properties = {
        "barbearia.perfil.endereco=Rua Exemplo, 33",
        "barbearia.perfil.google-place-id=ChIJteste123"})
@AutoConfigureMockMvc
@ActiveProfiles("test")
class AvaliacaoTest {

    /** Terça-feira, 17/11/2026, 08:00 em São Paulo. */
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
    @Autowired AvaliacaoRepository avaliacoes;
    @Autowired AgendamentoService service;
    @Autowired SimuladorGateway simulador;

    @BeforeEach
    @AfterEach
    void limpar() {
        avaliacoes.deleteAll();
        agendamentos.deleteAll();
        relogio.definir(AGORA);
    }

    @Test
    void clienteAvaliaUmaVezDepoisDoAtendimento() throws Exception {
        String id = atendimentoConcluido("10:00", "carlos eduardo silva", "11912345678", "carlos@exemplo.com");

        mvc.perform(get("/api/agendamentos/" + id + "/avaliacao"))
                .andExpect(status().isOk())
                .andExpect(jsonPath("$.podeAvaliar").value(true))
                .andExpect(jsonPath("$.avaliacao").doesNotExist());

        avaliar(id, 5, "Corte impecável!").andExpect(status().isCreated())
                .andExpect(jsonPath("$.cliente").value("Carlos S."))   // nunca o nome completo
                .andExpect(jsonPath("$.barbeiro").value("João"));

        avaliar(id, 1, "de novo").andExpect(status().isUnprocessableEntity());
        mvc.perform(get("/api/agendamentos/" + id + "/avaliacao"))
                .andExpect(jsonPath("$.podeAvaliar").value(false))
                .andExpect(jsonPath("$.avaliacao.nota").value(5));
    }

    @Test
    void naoAvaliaAntesDoAtendimentoNemDepoisDoPrazo() throws Exception {
        String pendente = reservar("10:00", "Ana Souza", "11911112222", "ana@exemplo.com");
        avaliar(pendente, 5, null).andExpect(status().isUnprocessableEntity());
        pagar(pendente);
        avaliar(pendente, 5, null).andExpect(status().isUnprocessableEntity()); // confirmado, ainda não atendido

        String antigo = atendimentoConcluido("11:00", "Bruno Lima", "11933334444", "bruno@exemplo.com");
        relogio.avancar(Duration.ofDays(31));
        avaliar(antigo, 4, null).andExpect(status().isUnprocessableEntity());

        avaliar(UUID.randomUUID().toString(), 5, null).andExpect(status().isNotFound());
        avaliar(antigo, 6, null).andExpect(status().isBadRequest());
    }

    @Test
    void reputacaoMostraMediaSemAvaliacoesOcultasELinkDoGoogle() throws Exception {
        avaliar(atendimentoConcluido("10:00", "Carlos Silva", "11912345678", "c@exemplo.com"), 5, "Top").andExpect(status().isCreated());
        avaliar(atendimentoConcluido("11:00", "Diego Alves", "11955556666", "d@exemplo.com"), 4, null).andExpect(status().isCreated());
        avaliar(atendimentoConcluido("12:00", "Eva Rocha", "11977778888", "e@exemplo.com"), 1, "ofensa").andExpect(status().isCreated());

        JsonNode lista = json.readTree(mvc.perform(get("/api/admin/avaliacoes").with(httpBasic("admin", "senha-de-teste-123")))
                .andExpect(status().isOk()).andReturn().getResponse().getContentAsString());
        long idOfensa = lista.get(0).get("id").asLong(); // mais recente primeiro
        assertThat(lista.get(0).get("comentario").asText()).isEqualTo("ofensa");

        // ocultar e responder exigem login e CSRF
        mvc.perform(post("/api/admin/avaliacoes/" + idOfensa + "/ocultar").with(csrf())
                .contentType(MediaType.APPLICATION_JSON).content("{\"oculta\":true}")).andExpect(status().isUnauthorized());
        mvc.perform(post("/api/admin/avaliacoes/" + idOfensa + "/ocultar").with(csrf()).with(httpBasic("admin", "senha-de-teste-123"))
                .contentType(MediaType.APPLICATION_JSON).content("{\"oculta\":true}")).andExpect(status().isOk());
        long idTop = lista.get(2).get("id").asLong();
        mvc.perform(post("/api/admin/avaliacoes/" + idTop + "/responder").with(csrf()).with(httpBasic("admin", "senha-de-teste-123"))
                .contentType(MediaType.APPLICATION_JSON).content("{\"texto\":\"Valeu, Carlos!\"}")).andExpect(status().isOk());

        mvc.perform(get("/api/reputacao"))
                .andExpect(status().isOk())
                .andExpect(jsonPath("$.clientes.total").value(2))
                .andExpect(jsonPath("$.clientes.media").value(4.5))
                .andExpect(jsonPath("$.clientes.avaliacoes.length()").value(2))
                .andExpect(jsonPath("$.clientes.avaliacoes[1].resposta").value("Valeu, Carlos!"))
                .andExpect(jsonPath("$.google").doesNotExist())   // sem chave da API: não consulta o Google
                .andExpect(jsonPath("$.linkAvaliarNoGoogle").value("https://search.google.com/local/writereview?placeid=ChIJteste123"));

        mvc.perform(get("/api/info"))
                .andExpect(jsonPath("$.perfil.endereco").value("Rua Exemplo, 33"))
                .andExpect(jsonPath("$.perfil.linkGoogleMaps").value(
                        "https://www.google.com/maps/search/?api=1&query=Rua+Exemplo%2C+33&query_place_id=ChIJteste123"));
    }

    // ---------------------------------------------------------------- auxiliares

    private String atendimentoConcluido(String hora, String nome, String telefone, String email) throws Exception {
        String id = reservar(hora, nome, telefone, email);
        pagar(id);
        mvc.perform(post("/api/admin/agendamentos/" + id + "/concluir").with(csrf())
                .with(httpBasic("admin", "senha-de-teste-123"))).andExpect(status().isOk());
        return id;
    }

    private String reservar(String hora, String nome, String telefone, String email) throws Exception {
        String corpo = """
                {"servicoId":1,"barbeiroId":1,"inicio":"2026-11-17T%s:00","clienteNome":"%s","clienteTelefone":"%s","clienteEmail":"%s"}
                """.formatted(hora, nome, telefone, email);
        String r = mvc.perform(post("/api/agendamentos").contentType(MediaType.APPLICATION_JSON).content(corpo))
                .andExpect(status().isCreated()).andReturn().getResponse().getContentAsString();
        return json.readTree(r).get("id").asText();
    }

    private void pagar(String id) {
        String pagamentoId = agendamentos.findById(UUID.fromString(id)).orElseThrow().getPagamentoId();
        simulador.aprovar(pagamentoId);
        service.processarPagamento(pagamentoId);
    }

    private org.springframework.test.web.servlet.ResultActions avaliar(String id, int nota, String comentario) throws Exception {
        String corpo = json.writeValueAsString(java.util.Map.of("nota", nota,
                "comentario", comentario == null ? "" : comentario));
        return mvc.perform(post("/api/agendamentos/" + id + "/avaliacao").contentType(MediaType.APPLICATION_JSON).content(corpo));
    }
}
