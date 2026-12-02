package br.com.barbearia.adapters.web;

import br.com.barbearia.adapters.web.Dtos.AvaliacaoPublicaDto;
import br.com.barbearia.adapters.web.Dtos.AvaliacoesPropriasDto;
import br.com.barbearia.adapters.web.Dtos.NovaAvaliacaoRequest;
import br.com.barbearia.adapters.web.Dtos.ReputacaoDto;
import br.com.barbearia.adapters.web.Dtos.SituacaoAvaliacaoDto;
import br.com.barbearia.application.AvaliacaoService;
import br.com.barbearia.application.PerfilProperties;
import br.com.barbearia.application.ReputacaoGoogle;
import jakarta.validation.Valid;
import org.springframework.http.HttpStatus;
import org.springframework.web.bind.annotation.GetMapping;
import org.springframework.web.bind.annotation.PathVariable;
import org.springframework.web.bind.annotation.PostMapping;
import org.springframework.web.bind.annotation.RequestBody;
import org.springframework.web.bind.annotation.RequestMapping;
import org.springframework.web.bind.annotation.ResponseStatus;
import org.springframework.web.bind.annotation.RestController;

import java.util.UUID;

@RestController
@RequestMapping("/api")
class AvaliacaoController {

    private final AvaliacaoService service;
    private final ReputacaoGoogle google;
    private final PerfilProperties perfil;

    AvaliacaoController(AvaliacaoService service, ReputacaoGoogle google, PerfilProperties perfil) {
        this.service = service;
        this.google = google;
        this.perfil = perfil;
    }

    /** Nota dos clientes (avaliações próprias) e, separada, a nota do Google. */
    @GetMapping("/reputacao")
    ReputacaoDto reputacao() {
        AvaliacaoService.Resumo r = service.resumo();
        AvaliacoesPropriasDto clientes = new AvaliacoesPropriasDto(r.media(), r.total(), r.porNota(),
                r.ultimas().stream().map(AvaliacaoPublicaDto::de).toList());
        return new ReputacaoDto(clientes, google.buscar().orElse(null),
                perfil.linkAvaliarNoGoogle(), perfil.linkGoogleMaps());
    }

    /** O link do agendamento (UUID) só é conhecido pelo cliente: é ele que autoriza a avaliação. */
    @GetMapping("/agendamentos/{id}/avaliacao")
    SituacaoAvaliacaoDto situacao(@PathVariable UUID id) {
        return SituacaoAvaliacaoDto.de(service.situacao(id));
    }

    @PostMapping("/agendamentos/{id}/avaliacao")
    @ResponseStatus(HttpStatus.CREATED)
    AvaliacaoPublicaDto avaliar(@PathVariable UUID id, @Valid @RequestBody NovaAvaliacaoRequest r) {
        return AvaliacaoPublicaDto.de(service.avaliar(id, r.nota(), r.comentario()));
    }
}
