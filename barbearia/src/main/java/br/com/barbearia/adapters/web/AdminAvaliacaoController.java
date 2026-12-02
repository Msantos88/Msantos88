package br.com.barbearia.adapters.web;

import br.com.barbearia.adapters.web.Dtos.AvaliacaoAdminDto;
import br.com.barbearia.adapters.web.Dtos.OcultarRequest;
import br.com.barbearia.adapters.web.Dtos.RespostaRequest;
import br.com.barbearia.application.AvaliacaoService;
import jakarta.validation.Valid;
import org.springframework.web.bind.annotation.GetMapping;
import org.springframework.web.bind.annotation.PathVariable;
import org.springframework.web.bind.annotation.PostMapping;
import org.springframework.web.bind.annotation.RequestBody;
import org.springframework.web.bind.annotation.RequestMapping;
import org.springframework.web.bind.annotation.RestController;

import java.util.List;

@RestController
@RequestMapping("/api/admin/avaliacoes")
class AdminAvaliacaoController {

    private final AvaliacaoService service;

    AdminAvaliacaoController(AvaliacaoService service) {
        this.service = service;
    }

    @GetMapping
    List<AvaliacaoAdminDto> listar() {
        return service.listarTodas().stream().map(AvaliacaoAdminDto::de).toList();
    }

    @PostMapping("/{id}/responder")
    AvaliacaoAdminDto responder(@PathVariable Long id, @Valid @RequestBody RespostaRequest r) {
        return AvaliacaoAdminDto.de(service.responder(id, r.texto()));
    }

    /** Esconde do site (ex.: ofensa ou dado pessoal). A nota continua registrada no painel. */
    @PostMapping("/{id}/ocultar")
    AvaliacaoAdminDto ocultar(@PathVariable Long id, @RequestBody OcultarRequest r) {
        return AvaliacaoAdminDto.de(service.definirOculta(id, r.oculta()));
    }
}
