package br.com.barbearia.adapters.web;

import br.com.barbearia.adapters.web.Dtos.ClienteMarcadoDto;
import br.com.barbearia.adapters.web.Dtos.MarcarClienteRequest;
import br.com.barbearia.application.ClienteMarcadoService;
import jakarta.validation.Valid;
import org.springframework.http.HttpStatus;
import org.springframework.web.bind.annotation.GetMapping;
import org.springframework.web.bind.annotation.PathVariable;
import org.springframework.web.bind.annotation.PostMapping;
import org.springframework.web.bind.annotation.RequestBody;
import org.springframework.web.bind.annotation.RequestMapping;
import org.springframework.web.bind.annotation.ResponseStatus;
import org.springframework.web.bind.annotation.RestController;

import java.util.List;

/** Clientes que precisam pagar sinal para reservar. */
@RestController
@RequestMapping("/api/admin/clientes-marcados")
class AdminClientesController {

    private final ClienteMarcadoService service;

    AdminClientesController(ClienteMarcadoService service) {
        this.service = service;
    }

    @GetMapping
    List<ClienteMarcadoDto> listar() {
        return service.listar().stream().map(ClienteMarcadoDto::de).toList();
    }

    /** Marca (ou atualiza o percentual de) um cliente pelo telefone. */
    @PostMapping
    ClienteMarcadoDto marcar(@Valid @RequestBody MarcarClienteRequest r) {
        return ClienteMarcadoDto.de(service.marcar(r.telefone(), r.email(), r.nome(), r.percentualSinal(), r.motivo()));
    }

    @PostMapping("/{id}/remover")
    @ResponseStatus(HttpStatus.NO_CONTENT)
    void remover(@PathVariable Long id) {
        service.desmarcar(id);
    }
}
